<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\Category;
use App\Models\DriverProfile;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DeliveryFeeRuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeliveryWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $customer;
    private User $owner;
    private User $driver;
    private Merchant $shop;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DeliveryFeeRuleSeeder::class);
        config()->set('mdms.payments.mock_enabled', true);

        $this->admin = User::factory()->admin()->create();
        $this->customer = User::factory()->create(['phone' => '+252907654321']);
        $this->owner = User::factory()->merchant()->create();
        $this->shop = Merchant::create([
            'user_id' => $this->owner->id, 'shop_name' => 'Bosaso Grill', 'shop_type' => 'restaurant',
            'address' => 'Main Road', 'status' => 'approved', 'latitude' => 11.2842, 'longitude' => 49.1816,
        ]);
        $this->product = Product::create([
            'merchant_id' => $this->shop->id, 'category_id' => Category::create(['category_name' => 'Grill'])->id,
            'product_name' => 'Chicken Suqaar', 'price' => 4.5,
        ]);
        $this->driver = $this->makeDriver('Abdi Rider');
    }

    private function makeDriver(string $name, string $availability = 'available', string $verification = 'approved'): User
    {
        $driver = User::factory()->driver()->create(['full_name' => $name]);
        DriverProfile::create([
            'user_id' => $driver->id, 'license_number' => 'L-'.$driver->id, 'motorcycle_plate' => 'P-'.$driver->id,
            'availability' => $availability, 'verification_status' => $verification,
        ]);

        return $driver->fresh('driverProfile');
    }

    private function placeFoodOrder(): Order
    {
        $this->actingAs($this->customer)->post("/customer/cart/{$this->product->id}", ['quantity' => 2]);
        $this->post('/customer/checkout', [
            'address' => 'Hawlwadaag', 'district' => 'bandar_qaasim', 'contact_name' => 'Amina', 'contact_phone' => '+252907654321', 'payment_method' => 'golis',
        ])->assertRedirect(route('customer.checkout.payment'));
        $this->get(route('customer.checkout.payment'))->assertOk();
        $this->post(route('customer.checkout.test-payment'))->assertRedirect();

        return Order::latest('id')->firstOrFail();
    }

    private function placeParcel(): Order
    {
        $this->actingAs($this->customer)->post('/customer/request/parcel_delivery', [
            'pickup_address' => 'Port', 'pickup_contact_name' => 'A', 'pickup_contact_phone' => '+252900000001',
            'pickup_district' => 'baalade',
            'address' => 'University', 'district' => 'bandar_qaasim', 'contact_name' => 'B', 'contact_phone' => '+252900000002', 'payment_method' => 'cash',
        ])->assertSessionHasNoErrors();

        return Order::latest('id')->firstOrFail();
    }

    private function step(User $user, string $url): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($user)->from('/back')->patch($url);
    }

    public function test_full_food_order_journey(): void
    {
        $order = $this->placeFoodOrder();
        $delivery = $order->delivery;

        // Shop: confirm → preparing
        $this->step($this->owner, "/merchant/orders/{$order->id}/confirm")->assertSessionHasNoErrors();
        $this->step($this->owner, "/merchant/orders/{$order->id}/prepare")->assertSessionHasNoErrors();
        $this->assertSame('preparing', $order->fresh()->status->value);

        // Admin assigns while the kitchen works
        $this->actingAs($this->admin)->post("/admin/dispatch/{$order->id}/assign", ['driver_id' => $this->driver->id])
            ->assertSessionHasNoErrors();
        $this->assertSame('assigned', $delivery->fresh()->delivery_status->value);
        $this->assertSame($this->driver->id, $delivery->fresh()->driver_id);
        $this->assertSame('preparing', $order->fresh()->status->value); // shop status untouched

        // Driver accepts and becomes busy
        $this->step($this->driver, "/driver/deliveries/{$delivery->id}/accept")->assertSessionHasNoErrors();
        $this->assertSame('busy', $this->driver->driverProfile->fresh()->availability->value);

        // Can't pick up before the shop says ready
        $this->step($this->driver, "/driver/deliveries/{$delivery->id}/pickup")->assertSessionHasErrors('workflow');

        $this->step($this->owner, "/merchant/orders/{$order->id}/ready")->assertSessionHasNoErrors();
        $this->step($this->driver, "/driver/deliveries/{$delivery->id}/pickup")->assertSessionHasNoErrors();
        $this->step($this->driver, "/driver/deliveries/{$delivery->id}/on-the-way")->assertSessionHasNoErrors();
        $this->assertSame('on_the_way', $order->fresh()->status->value);
        $this->step($this->driver, "/driver/deliveries/{$delivery->id}/deliver")->assertSessionHasNoErrors();

        $order->refresh();
        $delivery->refresh();
        $this->assertSame('delivered', $order->status->value);
        $this->assertNotNull($order->delivered_at);
        $this->assertSame('delivered', $delivery->delivery_status->value);
        $this->assertNotNull($delivery->accepted_at);
        $this->assertNotNull($delivery->picked_up_at);
        $this->assertNotNull($delivery->delivered_at);
        $this->assertSame('available', $this->driver->driverProfile->fresh()->availability->value);
        $this->assertSame(['assigned', 'accepted'], $delivery->assignments()->pluck('assignment_status')->map->value->all());

        $this->assertTrue(AppNotification::where('user_id', $this->customer->id)->where('title', "Order {$order->order_number} delivered")->exists());
        $this->assertTrue(AppNotification::where('user_id', $this->driver->id)->where('title', "New delivery job {$order->order_number}")->exists());

        // The customer can now rate it
        $this->actingAs($this->customer)->post("/customer/orders/{$order->id}/review", ['driver_rating' => 5, 'merchant_rating' => 4])
            ->assertSessionHasNoErrors();
    }

    public function test_parcel_goes_straight_to_dispatch(): void
    {
        $order = $this->placeParcel();

        $this->actingAs($this->admin)->get('/admin/dispatch')->assertOk()->assertSee($order->order_number)->assertSee('Abdi Rider');

        $this->actingAs($this->admin)->post("/admin/dispatch/{$order->id}/assign", ['driver_id' => $this->driver->id]);
        $this->assertSame('assigned', $order->fresh()->status->value);

        $delivery = $order->delivery;
        foreach (['accept', 'pickup', 'on-the-way', 'deliver'] as $action) {
            $this->step($this->driver, "/driver/deliveries/{$delivery->id}/{$action}")->assertSessionHasNoErrors();
        }
        $this->assertSame('delivered', $order->fresh()->status->value);
    }

    public function test_shop_orders_cannot_be_dispatched_before_confirmation(): void
    {
        $order = $this->placeFoodOrder();

        $this->actingAs($this->admin)->from('/admin/dispatch')
            ->post("/admin/dispatch/{$order->id}/assign", ['driver_id' => $this->driver->id])
            ->assertSessionHasErrors(['workflow' => 'The shop has not confirmed this order yet.']);
        $this->assertNull($order->delivery->fresh()->driver_id);
    }

    public function test_only_free_approved_drivers_can_be_assigned(): void
    {
        $offline = $this->makeDriver('Offline Rider', 'offline');
        $pending = $this->makeDriver('New Rider', 'available', 'pending');

        foreach ([$offline, $pending] as $driver) {
            $order = $this->placeParcel();
            $this->actingAs($this->admin)->post("/admin/dispatch/{$order->id}/assign", ['driver_id' => $driver->id])
                ->assertSessionHasErrors('workflow');
        }

        // A driver with a job in progress can't take a second one
        $first = $this->placeParcel();
        $this->actingAs($this->admin)->post("/admin/dispatch/{$first->id}/assign", ['driver_id' => $this->driver->id])->assertSessionHasNoErrors();
        $second = $this->placeParcel();
        $this->actingAs($this->admin)->post("/admin/dispatch/{$second->id}/assign", ['driver_id' => $this->driver->id])
            ->assertSessionHasErrors('workflow');
    }

    public function test_driver_can_decline_and_admin_is_told(): void
    {
        $order = $this->placeParcel();
        $this->actingAs($this->admin)->post("/admin/dispatch/{$order->id}/assign", ['driver_id' => $this->driver->id]);

        $this->actingAs($this->driver)->patch("/driver/deliveries/{$order->delivery->id}/reject", ['reason' => 'Flat tyre'])
            ->assertRedirect(route('driver.dashboard'));

        $this->assertSame('pending', $order->fresh()->status->value);
        $this->assertNull($order->delivery->fresh()->driver_id);
        $this->assertSame('pending', $order->delivery->fresh()->delivery_status->value);
        $this->assertTrue(AppNotification::where('user_id', $this->admin->id)->where('message', 'like', '%Flat tyre%')->exists());
    }

    public function test_admin_cannot_assign_driver_from_a_different_delivery_area(): void
    {
        $this->driver->driverProfile->update(['district' => 'baalade']);
        $order = $this->placeParcel();
        $order->update(['delivery_district' => 'bandar_qaasim']);

        $this->actingAs($this->admin)
            ->post("/admin/dispatch/{$order->id}/assign", ['driver_id' => $this->driver->id])
            ->assertSessionHasErrors('driver_id');

        $this->assertSame('pending', $order->delivery->fresh()->delivery_status->value);
    }

    public function test_admin_can_reassign_before_acceptance_only(): void
    {
        $other = $this->makeDriver('Second Rider');
        $order = $this->placeParcel();

        $this->actingAs($this->admin)->post("/admin/dispatch/{$order->id}/assign", ['driver_id' => $this->driver->id]);
        $this->actingAs($this->admin)->post("/admin/dispatch/{$order->id}/assign", ['driver_id' => $other->id])->assertSessionHasNoErrors();

        $delivery = $order->delivery->fresh();
        $this->assertSame($other->id, $delivery->driver_id);
        $this->assertSame(['assigned', 'cancelled', 'assigned'], $delivery->assignments()->pluck('assignment_status')->map->value->all());

        // The first driver lost access to the job
        $this->actingAs($this->driver)->patch("/driver/deliveries/{$delivery->id}/accept")->assertNotFound();

        $this->actingAs($other)->patch("/driver/deliveries/{$delivery->id}/accept");
        $this->actingAs($this->admin)->post("/admin/dispatch/{$order->id}/assign", ['driver_id' => $this->driver->id])
            ->assertSessionHasErrors('workflow');
    }

    public function test_people_cannot_touch_other_peoples_jobs(): void
    {
        $order = $this->placeFoodOrder();

        $otherOwner = User::factory()->merchant()->create();
        Merchant::create(['user_id' => $otherOwner->id, 'shop_name' => 'Other', 'shop_type' => 'shop', 'address' => 'X', 'status' => 'approved']);
        $this->actingAs($otherOwner)->patch("/merchant/orders/{$order->id}/confirm")->assertNotFound();
        $this->assertSame('pending', $order->fresh()->status->value);

        $this->actingAs($this->customer)->patch("/merchant/orders/{$order->id}/confirm")->assertForbidden();
        $this->actingAs($this->driver)->get("/driver/deliveries/{$order->delivery->id}")->assertNotFound();
    }

    public function test_merchant_dashboard_counts_only_its_own_shop(): void
    {
        $order = $this->placeFoodOrder();
        $rival = User::factory()->merchant()->create();
        Merchant::create(['user_id' => $rival->id, 'shop_name' => 'Rival', 'shop_type' => 'shop', 'address' => 'Port', 'status' => 'approved']);

        $this->actingAs($this->owner)->get('/merchant/dashboard')->assertOk()
            ->assertViewHas('newOrders', 1)->assertViewHas('monthSales', 0.0)->assertSee($order->order_number);

        $order->update(['status' => 'delivered', 'delivered_at' => now()]);
        $this->get('/merchant/dashboard')->assertViewHas('newOrders', 0)->assertViewHas('monthSales', 9.0);

        $this->actingAs($rival)->get('/merchant/dashboard')->assertOk()
            ->assertViewHas('monthSales', 0.0)->assertDontSee($order->order_number);
    }

    public function test_merchant_can_decline_a_new_order(): void
    {
        $order = $this->placeFoodOrder();
        $item = $order->items()->firstOrFail();
        $item->update(['stock_taken' => true]);
        $item->product->stocks()->create(['quantity' => 1]);

        $this->step($this->owner, "/merchant/orders/{$order->id}/reject")->assertSessionHasErrors('reason');
        $this->actingAs($this->owner)->patch("/merchant/orders/{$order->id}/reject", ['reason' => 'Sold out'])->assertSessionHasNoErrors();

        $this->assertSame(1 + $item->quantity, $item->product->stocks()->value('quantity'));
        $this->assertSame('cancelled', $order->fresh()->status->value);
        $this->assertSame('cancelled', $order->delivery->fresh()->delivery_status->value);
        $this->assertTrue(AppNotification::where('user_id', $this->customer->id)->where('message', 'like', '%Sold out%')->exists());
    }

    public function test_driver_availability_switch(): void
    {
        $this->actingAs($this->driver)->patch('/driver/availability', ['availability' => 'offline'])->assertSessionHasNoErrors();
        $this->assertSame('offline', $this->driver->driverProfile->fresh()->availability->value);
        $this->actingAs($this->driver)->patch('/driver/availability', ['availability' => 'busy'])->assertSessionHasErrors('availability');

        $this->actingAs($this->driver)->patch('/driver/availability', ['availability' => 'available']);
        $order = $this->placeParcel();
        $this->actingAs($this->admin)->post("/admin/dispatch/{$order->id}/assign", ['driver_id' => $this->driver->id]);
        $this->actingAs($this->driver)->patch('/driver/availability', ['availability' => 'offline'])->assertSessionHasErrors('workflow');

        $unverified = $this->makeDriver('New Rider', 'offline', 'pending');
        $this->actingAs($unverified)->patch('/driver/availability', ['availability' => 'available'])->assertSessionHasErrors('workflow');
    }

    public function test_pages_render(): void
    {
        $order = $this->placeFoodOrder();
        $this->step($this->owner, "/merchant/orders/{$order->id}/confirm");
        $this->actingAs($this->admin)->post("/admin/dispatch/{$order->id}/assign", ['driver_id' => $this->driver->id]);

        $this->actingAs($this->owner)->get('/merchant/orders?tab=kitchen')->assertOk()->assertSee($order->order_number)->assertSee('Start preparing');
        $this->actingAs($this->owner)->get('/merchant/dashboard')->assertOk()->assertSee('Open orders');
        $this->actingAs($this->admin)->get('/admin/dispatch')->assertOk()->assertSee('Waiting for driver to accept');
        $this->actingAs($this->driver)->get('/driver/dashboard')->assertOk()->assertSee('New jobs for you')->assertSee('Accept job');
        $this->actingAs($this->driver)->get('/driver/deliveries')->assertOk()->assertSee($order->order_number);
        $this->actingAs($this->driver)->get("/driver/deliveries/{$order->delivery->id}")->assertOk()->assertSee('Chicken Suqaar');
    }
}
