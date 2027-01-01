<?php

namespace Tests\Feature;

use App\Models\AdminActivityLog;
use App\Models\AppNotification;
use App\Models\Category;
use App\Models\DriverProfile;
use App\Models\Merchant;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    private function pendingDriver(): DriverProfile
    {
        return DriverProfile::create([
            'user_id' => User::factory()->driver()->create(['full_name' => 'Abdi Warsame'])->id,
            'license_number' => 'PL-1', 'motorcycle_plate' => 'BS-1',
        ]);
    }

    private function pendingMerchant(): Merchant
    {
        return Merchant::create([
            'user_id' => User::factory()->merchant()->create()->id,
            'shop_name' => 'Hodan Restaurant', 'shop_type' => 'restaurant', 'address' => 'Bosaso',
        ]);
    }

    public function test_admin_pages_render(): void
    {
        $this->pendingDriver();
        $this->pendingMerchant();

        foreach (['/admin/drivers' => 'Abdi Warsame', '/admin/merchants' => 'Hodan Restaurant',
            '/admin/users' => 'Abdi Warsame', '/admin/categories' => 'Add category', '/admin/activity' => 'Activity log'] as $url => $text) {
            $this->actingAs($this->admin)->get($url)->assertOk()->assertSee($text);
        }
    }

    public function test_admin_approves_driver_with_log_and_notification(): void
    {
        $driver = $this->pendingDriver();

        $this->actingAs($this->admin)->patch(route('admin.drivers.approve', $driver))->assertRedirect();

        $this->assertSame('approved', $driver->fresh()->verification_status->value);
        $this->assertTrue(AdminActivityLog::where('action', 'driver.approved')->exists());
        $this->assertSame('You are verified!', AppNotification::where('user_id', $driver->user_id)->value('title'));
    }

    public function test_admin_rejects_merchant_with_reason(): void
    {
        $merchant = $this->pendingMerchant();

        $this->actingAs($this->admin)->patch(route('admin.merchants.reject', $merchant), ['reason' => 'Address could not be verified']);

        $this->assertSame('rejected', $merchant->fresh()->status->value);
        $this->assertStringContainsString('Address could not be verified',
            AppNotification::where('user_id', $merchant->user_id)->value('message'));
    }

    public function test_approved_merchant_products_become_orderable_for_customers(): void
    {
        $merchant = $this->pendingMerchant();
        Product::create(['merchant_id' => $merchant->id, 'product_name' => 'Camel Steak', 'price' => 6]);
        $customer = User::factory()->create();

        $this->actingAs($customer)->get('/customer/services?q=camel')->assertDontSee('Hodan Restaurant');

        $this->actingAs($this->admin)->patch(route('admin.merchants.approve', $merchant));

        $this->actingAs($customer)->get('/customer/services?q=camel')->assertSee('Hodan Restaurant')->assertSee('Camel Steak');
    }

    public function test_admin_blocks_user_and_cannot_block_self(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($this->admin)->patch(route('admin.users.status', $customer), ['status' => 'blocked']);
        $this->assertSame('blocked', $customer->fresh()->status->value);

        $this->actingAs($this->admin)->patch(route('admin.users.status', $this->admin), ['status' => 'blocked'])
            ->assertSessionHasErrors('status');
        $this->assertSame('active', $this->admin->fresh()->status->value);

        // The blocked customer is signed out on their next request.
        $this->actingAs($customer->fresh())->get('/customer/dashboard')->assertRedirect(route('login'));
    }

    public function test_category_crud(): void
    {
        $this->actingAs($this->admin)->post(route('admin.categories.store'), ['category_name' => 'Drinks'])->assertRedirect();
        $category = Category::where('category_name', 'Drinks')->firstOrFail();

        $this->actingAs($this->admin)->post(route('admin.categories.store'), ['category_name' => 'Drinks'])
            ->assertSessionHasErrors('category_name');

        $this->actingAs($this->admin)->put(route('admin.categories.update', $category), ['category_name' => 'Cold drinks']);
        $this->assertSame('Cold drinks', $category->fresh()->category_name);

        $this->actingAs($this->admin)->delete(route('admin.categories.destroy', $category));
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_non_admins_cannot_manage(): void
    {
        $driver = $this->pendingDriver();

        $this->actingAs(User::factory()->create())->patch(route('admin.drivers.approve', $driver))->assertForbidden();
        $this->assertSame('pending', $driver->fresh()->verification_status->value);
    }

    public function test_merchant_manages_own_products_only(): void
    {
        Storage::fake('public');
        $merchant = $this->pendingMerchant();
        $owner = $merchant->owner;

        $this->actingAs($owner)->post(route('merchant.products.store'), [
            'product_name' => 'Chicken Suqaar', 'price' => '4.50', 'availability' => 'available',
            'image' => UploadedFile::fake()->image('suqaar.jpg'),
        ])->assertRedirect(route('merchant.products.index'));

        $product = Product::firstOrFail();
        $this->assertSame('4.50', $product->price);
        Storage::disk('public')->assertExists($product->image);

        $this->actingAs($owner)->patch(route('merchant.products.toggle', $product));
        $this->assertSame('unavailable', $product->fresh()->availability);

        $this->actingAs($owner)->delete(route('merchant.products.destroy', $product));
        $this->assertSoftDeleted($product);

        // Another merchant cannot touch it.
        $other = Merchant::create(['user_id' => User::factory()->merchant()->create()->id, 'shop_name' => 'X', 'shop_type' => 'shop', 'address' => 'Y']);
        $mine = Product::create(['merchant_id' => $merchant->id, 'product_name' => 'Rice', 'price' => 1]);
        $this->actingAs($other->owner)->get(route('merchant.products.edit', $mine))->assertNotFound();
        $this->actingAs($other->owner)->put(route('merchant.products.update', $mine), ['product_name' => 'Hacked', 'price' => 0, 'availability' => 'available'])->assertNotFound();
        $this->assertSame('Rice', $mine->fresh()->product_name);
    }

    public function test_merchant_adds_and_removes_extra_product_photos(): void
    {
        Storage::fake('public');
        $this->seed(\Database\Seeders\DeliveryFeeRuleSeeder::class);
        $merchant = $this->pendingMerchant();
        $merchant->update(['status' => 'approved']);
        $details = ['product_name' => 'Shoes', 'price' => '20.00', 'availability' => 'available'];
        $photos = fn (int $count) => array_map(fn (int $n) => UploadedFile::fake()->image("side{$n}.jpg"), range(1, $count));

        $this->actingAs($merchant->owner)->post(route('merchant.products.store'), $details + [
            'image' => UploadedFile::fake()->image('front.jpg'), 'photos' => $photos(4),
        ])->assertSessionHasNoErrors();

        $product = Product::firstOrFail();
        [$first, $second] = $product->photos;
        $this->assertCount(4, $product->photos);
        $this->actingAs(User::factory()->create())->get(route('customer.products.show', $product))
            ->assertOk()->assertSeeInOrder([$product->image, $first->path, $second->path]);

        // Two more would pass the limit, unless one is removed in the same save.
        $update = route('merchant.products.update', $product);
        $this->actingAs($merchant->owner)->put($update, $details + ['photos' => $photos(2)])->assertSessionHasErrors('photos');
        $this->put($update, $details + ['photos' => $photos(2), 'remove_photos' => [$first->id]])->assertSessionHasNoErrors();
        $this->assertSame(5, $product->photos()->count());
        Storage::disk('public')->assertMissing($first->path)->assertExists($second->path);

        // Photos of another product are left alone.
        $other = Product::create(['merchant_id' => $merchant->id, 'product_name' => 'Rice', 'price' => 1]);
        $this->put(route('merchant.products.update', $other), $details + ['remove_photos' => [$second->id]]);
        $this->assertModelExists($second);
        Storage::disk('public')->assertExists($second->path);

        $this->put($update, $details + ['remove_photos' => [$second->id], 'photos' => [UploadedFile::fake()->create('virus.pdf', 10)]])->assertSessionHasErrors('photos.0');
        $this->assertModelExists($second);
    }

    public function test_merchant_sets_sizes_and_colors_in_either_language(): void
    {
        $merchant = $this->pendingMerchant();
        $details = ['product_name' => 'Shoes', 'price' => '20.00', 'availability' => 'available'];

        $this->actingAs($merchant->owner)->post(route('merchant.products.store'), $details + ['sizes' => ' 40, 41,,40 ', 'colors' => 'madow, WHITE, Turquoise'])
            ->assertSessionHasNoErrors();
        $product = Product::firstOrFail();
        $this->assertSame(['40', '41'], $product->sizes);
        $this->assertSame(['Black', 'White', 'Turquoise'], $product->colors);

        $update = route('merchant.products.update', $product);
        $this->put($update, $details + ['sizes' => implode(',', range(1, 16))])->assertSessionHasErrors('sizes');
        $this->put($update, $details + ['sizes' => '', 'colors' => ''])->assertSessionHasNoErrors();
        $this->assertFalse($product->fresh()->hasOptions());
    }

    public function test_merchant_counts_stock_without_losing_sales_made_meanwhile(): void
    {
        $merchant = $this->pendingMerchant();
        $details = ['product_name' => 'Shoes', 'price' => '20.00', 'availability' => 'available', 'sizes' => '40, 41', 'colors' => 'Madow', 'track_stock' => '1'];
        $row = fn (string $size, $quantity, $was = null) => ['size' => $size, 'color' => 'Madow', 'quantity' => $quantity, 'was' => $was];

        $this->actingAs($merchant->owner)->post(route('merchant.products.store'), $details + ['stock' => [$row('40', 10), $row('41', '')]])->assertSessionHasNoErrors();
        $product = Product::firstOrFail();
        $this->assertSame([10, 0], [$product->stockFor('40', 'Black'), $product->stockFor('41', 'Black')]);

        // Two are sold while the merchant has the form open showing 10, then 5 are added.
        $product->stocks()->where('size', '40')->decrement('quantity', 2);
        $update = route('merchant.products.update', $product);
        $this->put($update, $details + ['stock' => [$row('40', 15, 10), $row('41', 0, 0)]])->assertSessionHasNoErrors();
        $this->assertSame(13, $product->fresh()->stockFor('40', 'Black'));
        $this->get(route('merchant.products.index'))->assertOk()->assertSee('1 choice sold out');

        $this->put($update, $details + ['stock' => [$row('40', -1, 13)]])->assertSessionHasErrors('stock.0.quantity');
        $this->put($update, ['track_stock' => null] + $details)->assertSessionHasNoErrors();
        $this->assertNull($product->fresh()->stockFor('40', 'Black'));
    }

    public function test_merchant_can_update_own_shop_profile_without_changing_approval(): void
    {
        $merchant = $this->pendingMerchant();
        $owner = $merchant->owner;

        $this->actingAs($owner)->get(route('merchant.profile.edit'))
            ->assertOk()
            ->assertSee('Shop profile');

        $this->actingAs($owner)->put(route('merchant.profile.update'), [
            'shop_name' => 'Hodan Kitchen',
            'description' => 'Somali meals made fresh.',
            'address' => 'New Road, Bosaso',
            'district' => 'burcad',
            'latitude' => '11.2842000',
            'longitude' => '49.1816000',
            'status' => 'approved',
            'shop_type' => 'shop',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $merchant->refresh();
        $this->assertSame('Hodan Kitchen', $merchant->shop_name);
        $this->assertSame('New Road, Bosaso', $merchant->address);
        $this->assertSame('pending', $merchant->status->value);
        $this->assertSame('restaurant', $merchant->shop_type->value);
    }

    public function test_merchant_profile_rejects_invalid_coordinates(): void
    {
        $merchant = $this->pendingMerchant();

        $this->actingAs($merchant->owner)
            ->from(route('merchant.profile.edit'))
            ->put(route('merchant.profile.update'), [
                'shop_name' => 'Hodan Restaurant',
                'address' => 'Bosaso',
                'latitude' => '91',
                'longitude' => '49',
            ])
            ->assertRedirect(route('merchant.profile.edit'))
            ->assertSessionHasErrors('latitude');

        $this->assertSame('Bosaso', $merchant->fresh()->address);
    }

    public function test_non_merchants_cannot_open_shop_profile(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('merchant.profile.edit'))
            ->assertForbidden();
    }
}
