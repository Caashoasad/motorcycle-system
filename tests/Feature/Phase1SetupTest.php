<?php

namespace Tests\Feature;

use App\Enums\OrderType;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\DeliveryFeeRule;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase1SetupTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_renders_with_live_pricing(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->get('/')
            ->assertOk()
            ->assertSee('OOGGO')
            ->assertDontSee('System status')
            ->assertSee('Order now')
            ->assertSee('Parcel delivery')
            ->assertSee('$1.50'); // parcel base fee from the seeded rule
    }

    public function test_seeders_are_idempotent(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(4, DeliveryFeeRule::count());
        $this->assertSame(1, User::where('role', UserRole::Admin->value)->count());
    }

    public function test_seeded_admin_password_is_hashed(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('phone', config('mdms.admin.phone'))->firstOrFail();

        $this->assertNotSame(config('mdms.admin.password'), $admin->password);
        $this->assertTrue(password_verify(config('mdms.admin.password'), $admin->password));
        $this->assertTrue($admin->isAdmin());
    }

    public function test_fee_rule_applies_formula_and_minimum(): void
    {
        $this->seed(DatabaseSeeder::class);

        $rule = DeliveryFeeRule::currentFor(OrderType::FoodOrder);

        $this->assertNotNull($rule);
        $this->assertSame(2.30, $rule->feeFor(5, 4));  // 1.50 + 0.80 × 1
        $this->assertSame(1.50, $rule->feeFor(0, 4));  // never below min_fee
    }

    public function test_archived_product_keeps_order_history(): void
    {
        $merchantUser = User::factory()->merchant()->create();
        $merchant = Merchant::create([
            'user_id' => $merchantUser->id,
            'shop_name' => 'Bosaso Grill',
            'shop_type' => 'restaurant',
            'address' => 'Main Road, Bosaso',
        ]);
        $product = Product::create([
            'merchant_id' => $merchant->id,
            'category_id' => Category::create(['category_name' => 'Grill'])->id,
            'product_name' => 'Chicken Suqaar',
            'price' => 4.50,
        ]);
        $order = Order::create([
            'order_number' => 'MDMS-TEST-0001',
            'customer_id' => User::factory()->create()->id,
            'merchant_id' => $merchant->id,
            'order_type' => OrderType::FoodOrder,
            'pickup_address' => 'Bosaso Grill',
            'delivery_address' => 'Customer home',
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->product_name,
            'quantity' => 2,
            'unit_price' => 4.50,
            'subtotal' => 9.00,
        ]);

        $product->delete(); // soft delete (archive)

        $this->assertSoftDeleted($product);
        $this->assertSame(0, Product::count());
        $this->assertSame('Chicken Suqaar', $order->items()->first()->product->product_name);
    }
}
