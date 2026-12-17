<?php

namespace Tests\Feature;

use App\Enums\DriverAvailability;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\User;
use Database\Seeders\DeliveryFeeRuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DeliveryFeeRuleSeeder::class);
    }

    public function test_customer_can_login_and_create_a_delivery_request(): void
    {
        $customer = User::factory()->create([
            'email' => 'api.customer@example.test',
            'password' => 'Password123',
            'role' => UserRole::Customer,
        ]);

        $login = $this->postJson('/api/v1/auth/login', [
            'email' => 'api.customer@example.test',
            'password' => 'Password123',
        ])->assertOk();

        $token = $login->json('token');

        $this->withToken($token)->postJson('/api/v1/customer/orders/delivery-request', [
            'order_type' => 'parcel_delivery',
            'pickup_address' => 'Central Market',
            'pickup_district' => 'baalade',
            'pickup_latitude' => 11.285,
            'pickup_longitude' => 49.185,
            'pickup_contact_name' => 'Asha',
            'pickup_contact_phone' => '+252900000101',
            'delivery_address' => 'Port',
            'delivery_district' => 'bandar_qaasim',
            'delivery_latitude' => 11.300,
            'delivery_longitude' => 49.170,
            'delivery_contact_name' => 'Omar',
            'delivery_contact_phone' => '+252900000102',
            'payment_method' => 'cash',
        ])->assertCreated()
            ->assertJsonPath('order_type', 'parcel_delivery')
            ->assertJsonPath('payments.0.payment_method', 'cash');

        $this->assertDatabaseHas('orders', ['customer_id' => $customer->id, 'order_type' => 'parcel_delivery']);
    }

    public function test_driver_cannot_access_another_drivers_delivery(): void
    {
        $customer = User::factory()->create(['role' => UserRole::Customer]);
        $driver = User::factory()->driver()->create(['password' => 'Password123']);
        $other = User::factory()->driver()->create(['password' => 'Password123']);

        $order = Order::create([
            'order_number' => 'MDMS-API-TEST',
            'customer_id' => $customer->id,
            'order_type' => 'parcel_delivery',
            'pickup_address' => 'Pickup',
            'delivery_address' => 'Dropoff',
        ]);
        $delivery = Delivery::create([
            'order_id' => $order->id,
            'driver_id' => $other->id,
            'delivery_status' => 'assigned',
        ]);

        $login = $this->postJson('/api/v1/auth/login', [
            'email' => $driver->email,
            'password' => 'Password123',
        ]);

        $login->assertOk();
        $this->withToken($login->json('token'))
            ->patchJson("/api/v1/driver/deliveries/{$delivery->id}/accept")
            ->assertNotFound();
    }
}
