<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\DriverCurrentLocation;
use App\Models\DriverLocation;
use App\Models\DriverProfile;
use App\Models\Order;
use App\Models\User;
use Database\Seeders\DeliveryFeeRuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class TrackingTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $customer;
    private User $driver;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DeliveryFeeRuleSeeder::class);

        $this->admin = User::factory()->admin()->create();
        $this->customer = User::factory()->create(['full_name' => 'Amina Yusuf']);
        $this->driver = $this->makeDriver('Abdi Rider');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function makeDriver(string $name, string $availability = 'available'): User
    {
        $driver = User::factory()->driver()->create(['full_name' => $name]);
        DriverProfile::create([
            'user_id' => $driver->id, 'license_number' => 'L-'.$driver->id, 'motorcycle_plate' => 'P-'.$driver->id,
            'availability' => $availability, 'verification_status' => 'approved',
        ]);

        return $driver->fresh('driverProfile');
    }

    /** A parcel order assigned to and accepted by $this->driver. */
    private function acceptedParcel(): Order
    {
        $this->actingAs($this->customer)->post('/customer/request/parcel_delivery', [
            'pickup_address' => 'Port', 'pickup_latitude' => '11.2850', 'pickup_longitude' => '49.1850',
            'pickup_district' => 'baalade',
            'pickup_contact_name' => 'A', 'pickup_contact_phone' => '+252900000001',
            'address' => 'University', 'latitude' => '11.3000', 'longitude' => '49.1700',
            'district' => 'bandar_qaasim',
            'contact_name' => 'B', 'contact_phone' => '+252900000002', 'payment_method' => 'cash',
        ])->assertSessionHasNoErrors();
        $order = Order::latest('id')->firstOrFail();

        $this->actingAs($this->admin)->post("/admin/dispatch/{$order->id}/assign", ['driver_id' => $this->driver->id]);
        $this->actingAs($this->driver)->patch("/driver/deliveries/{$order->delivery->id}/accept")->assertSessionHasNoErrors();

        return $order;
    }

    private function ping(User $driver, float $lat, float $lng): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($driver)->postJson('/driver/location', ['latitude' => $lat, 'longitude' => $lng, 'heading' => 370, 'speed_kmh' => 25]);
    }

    public function test_driver_location_is_stored_and_trail_is_throttled(): void
    {
        // Online, no job: current position only
        $this->ping($this->driver, 11.28, 49.18)->assertOk()->assertJson(['tracked' => true, 'delivery_id' => null]);
        $this->assertSame(10, DriverCurrentLocation::find($this->driver->id)->heading); // 370° wraps to 10°
        $this->assertSame(0, DriverLocation::count());

        $order = $this->acceptedParcel();
        Carbon::setTestNow(now());
        $this->ping($this->driver, 11.281, 49.181)->assertJson(['delivery_id' => $order->delivery->id]);
        $this->ping($this->driver, 11.282, 49.182); // within 10 s: no new trail point
        $this->assertSame(1, DriverLocation::count());
        $this->assertEqualsWithDelta(11.282, (float) DriverCurrentLocation::find($this->driver->id)->latitude, 0.00001);

        Carbon::setTestNow(now()->addSeconds(11));
        $this->ping($this->driver, 11.283, 49.183);
        $this->assertSame(2, DriverLocation::where('delivery_id', $order->delivery->id)->count());

        $this->actingAs($this->driver)->postJson('/driver/location', ['latitude' => 120, 'longitude' => 49])->assertUnprocessable();
    }

    public function test_offline_drivers_are_not_tracked(): void
    {
        $offline = $this->makeDriver('Sleepy Rider', 'offline');
        $this->ping($offline, 11.28, 49.18)->assertStatus(409);
        $this->assertNull(DriverCurrentLocation::find($offline->id));
    }

    public function test_customer_sees_their_driver_live_and_nobody_else_can(): void
    {
        $order = $this->acceptedParcel();
        $this->ping($this->driver, 11.29, 49.18);

        $this->actingAs($this->customer)->getJson("/customer/orders/{$order->id}/tracking")
            ->assertOk()
            ->assertJsonPath('live', true)
            ->assertJsonPath('driver.name', 'Abdi Rider')
            ->assertJsonPath('driver.lat', 11.29)
            ->assertJsonPath('dropoff.lat', 11.3)
            ->assertJsonPath('pickup.lng', 49.185);

        $this->actingAs($this->customer)->get("/customer/orders/{$order->id}")->assertOk()->assertSee('Track your driver')->assertSee('data-track-url', false);

        $stranger = User::factory()->create();
        $this->actingAs($stranger)->getJson("/customer/orders/{$order->id}/tracking")->assertNotFound();

        // After delivery the map stops being live and hides the driver's position.
        foreach (['pickup', 'on-the-way', 'deliver'] as $step) {
            $this->actingAs($this->driver)->patch("/driver/deliveries/{$order->delivery->id}/{$step}");
        }
        $this->actingAs($this->customer)->getJson("/customer/orders/{$order->id}/tracking")
            ->assertJsonPath('live', false)->assertJsonPath('driver', null)->assertJsonCount(1, 'trail');
    }

    public function test_admin_live_map_lists_fresh_online_drivers(): void
    {
        $order = $this->acceptedParcel();
        $this->ping($this->driver, 11.29, 49.18);

        $idle = $this->makeDriver('Idle Rider');
        $this->ping($idle, 11.27, 49.17);

        $stale = $this->makeDriver('Stale Rider');
        $this->ping($stale, 11.26, 49.16);
        DriverCurrentLocation::whereKey($stale->id)->update(['updated_at' => now()->subHour()]);

        $this->actingAs($this->admin)->get('/admin/tracking')->assertOk()->assertSee('liveMap', false);
        $json = $this->actingAs($this->admin)->getJson('/admin/tracking/data')->assertOk()->json('drivers');

        $byName = collect($json)->keyBy('name');
        $this->assertEqualsCanonicalizing(['Abdi Rider', 'Idle Rider'], $byName->keys()->all());
        $this->assertSame($order->order_number, $byName['Abdi Rider']['job']['order_number']);
        $this->assertNull($byName['Idle Rider']['job']);

        $this->actingAs($this->customer)->getJson('/admin/tracking/data')->assertForbidden();
    }

    public function test_driver_can_report_a_failed_delivery(): void
    {
        $order = $this->acceptedParcel();
        $delivery = $order->delivery;

        $this->actingAs($this->driver)->from('/back')->patch("/driver/deliveries/{$delivery->id}/fail")->assertSessionHasErrors('reason');
        $this->actingAs($this->driver)->patch("/driver/deliveries/{$delivery->id}/fail", ['reason' => 'Customer not answering'])
            ->assertSessionHasNoErrors();

        $this->assertSame('failed', $delivery->fresh()->delivery_status->value);
        $this->assertSame('Customer not answering', $delivery->fresh()->failure_reason);
        $this->assertSame('cancelled', $order->fresh()->status->value);
        $this->assertSame('Delivery failed: Customer not answering', $order->fresh()->cancellation_reason);
        $this->assertSame('available', $this->driver->driverProfile->fresh()->availability->value);
        $this->assertTrue(AppNotification::where('user_id', $this->customer->id)->where('title', 'like', '%could not be delivered%')->exists());
        $this->assertTrue(AppNotification::where('user_id', $this->admin->id)->where('title', 'like', 'Delivery failed%')->exists());

        // A failed job can't be "delivered" afterwards
        $this->actingAs($this->driver)->patch("/driver/deliveries/{$delivery->id}/deliver")->assertSessionHasErrors('workflow');
    }

    public function test_admin_orders_list_filters_and_detail_page(): void
    {
        $order = $this->acceptedParcel();
        $this->actingAs($this->customer)->post('/customer/request/personal_pickup', [
            'pickup_address' => 'Hotel', 'pickup_contact_name' => 'A', 'pickup_contact_phone' => '+252900000003',
            'pickup_district' => 'baalade',
            'address' => 'Airport', 'district' => 'bandar_qaasim', 'contact_name' => 'B', 'contact_phone' => '+252900000004', 'payment_method' => 'cash',
        ]);
        $pickup = Order::where('order_type', 'personal_pickup')->firstOrFail();

        $this->actingAs($this->admin)->get('/admin/orders')->assertOk()->assertSee($order->order_number)->assertSee($pickup->order_number);
        $this->actingAs($this->admin)->get('/admin/orders?type=personal_pickup')->assertSee($pickup->order_number)->assertDontSee($order->order_number);
        $this->actingAs($this->admin)->get('/admin/orders?q='.$order->order_number)->assertSee($order->order_number)->assertDontSee($pickup->order_number);
        $this->actingAs($this->admin)->get('/admin/orders?tab=delivered')->assertDontSee($order->order_number);

        $this->actingAs($this->admin)->get("/admin/orders/{$order->id}")
            ->assertOk()
            ->assertSee('Driver assignments')
            ->assertSee('Abdi Rider')
            ->assertSee('Driver Accepted')       // status history entry
            ->assertSee('data-track-url', false);

        // Unassigned order offers the assign form
        $this->actingAs($this->admin)->get("/admin/orders/{$pickup->id}")->assertSee('Assign a driver');
    }

    public function test_customer_order_history_filters(): void
    {
        $order = $this->acceptedParcel();
        $this->actingAs($this->customer)->post('/customer/request/personal_pickup', [
            'pickup_address' => 'Hotel', 'pickup_contact_name' => 'A', 'pickup_contact_phone' => '+252900000003',
            'pickup_district' => 'baalade',
            'address' => 'Airport', 'district' => 'bandar_qaasim', 'contact_name' => 'B', 'contact_phone' => '+252900000004', 'payment_method' => 'cash',
        ]);
        $other = Order::latest('id')->firstOrFail();
        // No "reason" field at all must still work (it used to crash).
        $this->actingAs($this->customer)->patch("/customer/orders/{$other->id}/cancel")->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('cancelled', $other->fresh()->status->value);

        // Compare the listed orders (the page also shows order numbers in the notification menu).
        $listed = fn (string $query) => $this->actingAs($this->customer)->get('/customer/orders'.$query)
            ->assertOk()->viewData('orders')->pluck('id')->all();

        $this->assertSame([$order->id], $listed('?filter=active'));
        $this->assertSame([$other->id], $listed('?filter=cancelled'));
        $this->assertSame([$other->id], $listed('?q=Airport'));
        $this->assertEqualsCanonicalizing([$order->id, $other->id], $listed(''));
    }

    public function test_public_home_shows_the_signed_in_persons_orders(): void
    {
        $order = $this->acceptedParcel();
        $stranger = User::factory()->create();

        \Illuminate\Support\Facades\Auth::logout();
        $this->get('/')->assertOk()->assertDontSee('my-orders', false); // guests: no section

        $this->actingAs($this->customer)->get('/')->assertOk()
            ->assertSee('Your orders')->assertSee($order->order_number)
            ->assertSee(route('customer.orders.show', $order), false)
            ->assertSee('1 in progress')->assertSee('My orders');

        $this->actingAs($stranger)->get('/')->assertSee('No orders yet')->assertDontSee($order->order_number);

        $this->actingAs($this->driver)->get('/')->assertSee('Your deliveries')
            ->assertSee(route('driver.deliveries.show', $order->delivery), false);
        $this->actingAs($this->admin)->get('/')->assertSee('Latest orders')->assertSee(route('admin.orders.show', $order), false);
    }

    public function test_driver_pages_show_gps_and_map(): void
    {
        $order = $this->acceptedParcel();

        $this->actingAs($this->driver)->get('/driver/dashboard')->assertOk()->assertSee('gpsStatus', false)->assertSee('driver-gps.js', false);
        $this->actingAs($this->driver)->get("/driver/deliveries/{$order->delivery->id}")->assertOk()
            ->assertSee('data-track-url', false)->assertSee('Report failed');
        $this->actingAs($this->driver)->getJson("/driver/deliveries/{$order->delivery->id}/tracking")->assertOk()->assertJsonPath('live', true);
    }
}
