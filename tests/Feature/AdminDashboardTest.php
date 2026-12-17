<?php

namespace Tests\Feature;

use App\Enums\OrderType;
use App\Models\DriverProfile;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\AdminDashboardStats;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function makeOrder(User $customer, array $attrs = []): Order
    {
        static $n = 0;

        // forceFill: created_at is deliberately not mass-assignable on Order.
        return tap((new Order)->forceFill($attrs + [
            'order_number' => 'T-'.(++$n),
            'customer_id' => $customer->id,
            'order_type' => OrderType::ParcelDelivery,
            'pickup_address' => 'A',
            'delivery_address' => 'B',
        ]))->save();
    }

    public function test_empty_dashboard_renders_with_empty_states(): void
    {
        $admin = User::factory()->admin()->create(['full_name' => 'Abdullahi Ahmed']);

        $this->actingAs($admin)->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Welcome back, Abdullahi')
            ->assertSee('No orders yet')
            ->assertSee('No paid orders in the last 12 months yet')
            ->assertSee('Nothing waiting for review');
    }

    public function test_kpis_reflect_database(): void
    {
        Carbon::setTestNow('2026-12-14 12:00:00');

        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create();

        // Drivers: 2 approved (1 available, 1 busy), 1 pending.
        foreach ([['approved', 'available'], ['approved', 'busy'], ['pending', 'offline']] as $i => [$v, $a]) {
            DriverProfile::create([
                'user_id' => User::factory()->driver()->create()->id,
                'license_number' => "L{$i}", 'motorcycle_plate' => "P{$i}",
                'verification_status' => $v, 'availability' => $a,
            ]);
        }

        Merchant::create([
            'user_id' => User::factory()->merchant()->create()->id,
            'shop_name' => 'Waiting Shop', 'shop_type' => 'shop', 'address' => 'X', 'status' => 'pending',
        ]);

        // Orders: 3 today, 2 yesterday (one carries the payments below) → +50%.
        $this->makeOrder($customer, ['created_at' => now()->subDay()]);
        foreach (range(1, 3) as $_) {
            $this->makeOrder($customer);
        }

        // Paid revenue: $30 this month, $20 in the same period last month → +50%.
        $order = $this->makeOrder($customer, ['created_at' => now()->subDay()]);
        Payment::create(['order_id' => $order->id, 'payment_method' => 'cash', 'amount' => 30, 'payment_status' => 'paid', 'paid_at' => now()->subDays(2)]);
        Payment::create(['order_id' => $order->id, 'payment_method' => 'cash', 'amount' => 20, 'payment_status' => 'paid', 'paid_at' => now()->subMonthNoOverflow()->subDays(2)]);
        Payment::create(['order_id' => $order->id, 'payment_method' => 'cash', 'amount' => 999, 'payment_status' => 'failed']);

        $kpis = app(AdminDashboardStats::class)->kpis();
        $tile = fn (string $group, string $label) => collect($kpis[$group])->firstWhere('label', $label);

        $this->assertSame(2, $tile('drivers', 'Verified drivers')['value']);
        $this->assertSame(2, $tile('drivers', 'Online now')['value']);
        $this->assertSame(1, $tile('drivers', 'Available')['value']);
        $this->assertSame(1, $kpis['pendingDrivers']);
        $this->assertSame(1, $kpis['pendingMerchants']);

        $this->assertSame(3, $tile('business', "Today's orders")['value']);
        $this->assertSame(['direction' => 'up', 'percent' => 50.0], $tile('business', "Today's orders")['trend']);

        $this->assertSame(30.0, $tile('business', 'Revenue this month')['value']);
        $this->assertSame(['direction' => 'up', 'percent' => 50.0], $tile('business', 'Revenue this month')['trend']);

        $revenue = app(AdminDashboardStats::class)->monthlyRevenue();
        $this->assertCount(12, $revenue['labels']);
        $this->assertSame('Dec', end($revenue['labels']));
        $this->assertSame(30.0, end($revenue['revenue']));
        $this->assertSame(20.0, $revenue['revenue'][10]);

        $this->actingAs($admin)->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('2 registrations waiting for review')
            ->assertSee('Waiting Shop')
            ->assertSee('$30.00');

        Carbon::setTestNow();
    }

    public function test_sidebar_links_to_finance_modules(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/admin/dashboard')
            ->assertSee('Dispatch board')
            ->assertSee(route('admin.dispatch.index'), false)
            ->assertSee(route('admin.tracking.index'), false)
            ->assertSee(route('admin.payments.index'), false)
            ->assertSee(route('admin.delivery-fees.index'), false)
            ->assertSee(route('admin.reports.index'), false)
            ->assertDontSee('Arrives in Phase 9')
            ->assertSee('aria-current="page"', false);
    }
}
