<?php

namespace Tests\Feature;

use App\Models\AdminActivityLog;
use App\Models\DeliveryFeeRule;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminFinanceTest extends TestCase
{
    use RefreshDatabase;

    private function order(User $customer, array $attributes = []): Order
    {
        static $sequence = 0;

        return tap((new Order)->forceFill($attributes + [
            'order_number' => 'FIN-'.(++$sequence),
            'customer_id' => $customer->id,
            'order_type' => 'parcel_delivery',
            'pickup_address' => 'Pickup',
            'delivery_address' => 'Dropoff',
        ]))->save();
    }

    public function test_admin_can_mark_pending_payment_paid_and_audit_it(): void
    {
        $admin = User::factory()->admin()->create();
        $order = $this->order(User::factory()->create());
        $payment = Payment::create([
            'order_id' => $order->id,
            'payment_method' => 'evc_plus',
            'amount' => 12.50,
            'payment_status' => 'pending',
        ]);

        $this->actingAs($admin)->patch(route('admin.payments.update', $payment), [
            'payment_status' => 'paid',
            'transaction_reference' => 'EVC-123456',
        ])->assertRedirect();

        $payment->refresh();
        $this->assertSame('paid', $payment->payment_status->value);
        $this->assertNotNull($payment->paid_at);
        $this->assertSame('EVC-123456', $payment->transaction_reference);
        $this->assertTrue(AdminActivityLog::where('action', 'payment.status_updated')->exists());
    }

    public function test_payment_cannot_be_changed_after_failed_state(): void
    {
        $admin = User::factory()->admin()->create();
        $payment = Payment::create([
            'order_id' => $this->order(User::factory()->create())->id,
            'payment_method' => 'cash',
            'amount' => 5,
            'payment_status' => 'failed',
        ]);

        $this->actingAs($admin)->patch(route('admin.payments.update', $payment), [
            'payment_status' => 'paid',
        ])->assertUnprocessable();

        $this->assertSame('failed', $payment->fresh()->payment_status->value);
    }

    public function test_non_admin_cannot_open_payment_management(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.payments.index'))
            ->assertForbidden();
    }

    public function test_payment_list_accepts_an_end_date_without_a_start_date(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.payments.index', ['to' => today()->toDateString()]))
            ->assertOk();
    }

    public function test_admin_can_schedule_a_new_fee_without_losing_old_rule(): void
    {
        $admin = User::factory()->admin()->create();
        $existing = DeliveryFeeRule::create([
            'service_type' => 'parcel_delivery',
            'base_fee' => 1.50,
            'price_per_km' => 0.30,
            'min_fee' => 1.50,
            'effective_from' => now()->subDay(),
            'is_active' => true,
        ]);
        $startsAt = now()->addHour()->startOfMinute();

        $this->actingAs($admin)->post(route('admin.delivery-fees.store'), [
            'service_type' => 'parcel_delivery',
            'base_fee' => '2.00',
            'price_per_km' => '0.40',
            'min_fee' => '2.00',
            'effective_from' => $startsAt->format('Y-m-d\TH:i'),
        ])->assertRedirect()->assertSessionHasNoErrors();

        $newRule = DeliveryFeeRule::where('service_type', 'parcel_delivery')
            ->latest('id')
            ->firstOrFail();
        $this->assertSame('2.00', $newRule->base_fee);
        $this->assertSame($startsAt->toDateTimeString(), $newRule->effective_from->toDateTimeString());
        $this->assertSame($startsAt->copy()->subSecond()->toDateTimeString(), $existing->fresh()->effective_to->toDateTimeString());
    }

    public function test_fee_schedule_rejects_negative_amounts(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->from(route('admin.delivery-fees.index'))
            ->post(route('admin.delivery-fees.store'), [
                'service_type' => 'food_order',
                'base_fee' => '-1',
                'price_per_km' => '0.25',
                'min_fee' => '1',
                'effective_from' => now()->addHour()->format('Y-m-d\TH:i'),
            ])
            ->assertRedirect(route('admin.delivery-fees.index'))
            ->assertSessionHasErrors('base_fee');

        $this->assertSame(0, DeliveryFeeRule::count());
    }

    public function test_reports_reflect_orders_payments_and_merchant_sales(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->merchant()->create();
        $merchant = $owner->merchant()->create([
            'shop_name' => 'Bosaso Bites',
            'shop_type' => 'restaurant',
            'address' => 'Main Road',
            'status' => 'approved',
        ]);
        $customer = User::factory()->create();
        $order = $this->order($customer, [
            'merchant_id' => $merchant->id,
            'order_type' => 'food_order',
            'status' => 'delivered',
            'total_amount' => 18.00,
            'delivery_fee' => 3.00,
            'created_at' => now(),
        ]);
        Payment::create([
            'order_id' => $order->id,
            'payment_method' => 'cash',
            'amount' => 18.00,
            'payment_status' => 'paid',
            'paid_at' => now(),
        ]);

        $this->actingAs($admin)->get(route('admin.reports.index', [
            'from' => today()->toDateString(),
            'to' => today()->toDateString(),
        ]))
            ->assertOk()
            ->assertSee('Bosaso Bites')
            ->assertSee('$18.00')
            ->assertSee('Food Order');
    }
}
