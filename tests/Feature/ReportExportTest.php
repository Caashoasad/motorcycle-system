<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportExportTest extends TestCase
{
    use RefreshDatabase;

    private function order(User $customer, string $number, string $createdAt): void
    {
        (new Order)->forceFill([
            'order_number' => $number, 'customer_id' => $customer->id, 'order_type' => 'parcel_delivery', 'status' => 'delivered',
            'pickup_address' => 'Pickup', 'delivery_address' => 'Dropoff', 'total_amount' => 18, 'created_at' => $createdAt,
        ])->save();
    }

    public function test_csv_has_only_the_period_and_neutralises_formulas(): void
    {
        $customer = User::factory()->create(['full_name' => '=HYPERLINK("http://evil.example")']);
        $this->order($customer, 'IN-1', '2026-03-10 12:00:00');
        $this->order($customer, 'OUT-1', '2026-04-10 12:00:00');

        $csv = $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/reports/export?from=2026-03-01&to=2026-03-31')
            ->assertOk()
            ->assertDownload('orders-2026-03-01-to-2026-03-31.csv')
            ->streamedContent();

        $this->assertStringContainsString('IN-1', $csv);
        $this->assertStringContainsString('18.00', $csv);
        $this->assertStringNotContainsString('OUT-1', $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);
    }

    public function test_non_admin_cannot_export(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin/reports/export')->assertForbidden();
    }
}
