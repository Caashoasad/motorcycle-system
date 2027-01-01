<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_data_covers_every_role_and_is_not_duplicated(): void
    {
        Storage::fake('public');
        $this->seed(DemoSeeder::class);
        $orders = Order::count();
        $this->seed(DemoSeeder::class);

        $this->assertSame($orders, Order::count());
        $this->assertGreaterThan(0, Order::where('status', OrderStatus::Delivered)->count());
        $this->assertGreaterThan(0, Order::where('status', OrderStatus::Pending)->count());
        $this->assertSame(0, Order::where('created_at', '>', now())->count());

        foreach (['customer', 'driver', 'merchant'] as $role) {
            $this->actingAs(User::where('email', "{$role}@demo.test")->firstOrFail())->get("/{$role}/dashboard")->assertOk();
        }
    }

    public function test_it_refuses_to_run_in_production(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        $this->expectException(RuntimeException::class);
        $this->app->make(DemoSeeder::class)->run();
    }
}
