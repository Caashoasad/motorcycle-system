<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('platform_fee', 10, 2)->default(0)->after('delivery_fee');
            $table->decimal('merchant_commission', 10, 2)->default(0)->after('platform_fee');
            $table->decimal('driver_earnings', 10, 2)->default(0)->after('merchant_commission');
        });

        DB::table('orders')->orderBy('id')->chunkById(500, function ($orders): void {
            foreach ($orders as $order) {
                $distance = DB::table('deliveries')->where('order_id', $order->id)->value('distance_km');
                $platformFee = $distance !== null && (float) $distance > 4
                    ? 0.15
                    : 0.08;
                $merchantCommission = $order->merchant_id !== null ? 0.10 : 0.00;
                $driverEarnings = max(0, (float) $order->delivery_fee - $platformFee);

                DB::table('orders')->where('id', $order->id)->update([
                    'platform_fee' => $platformFee,
                    'merchant_commission' => $merchantCommission,
                    'driver_earnings' => round($driverEarnings, 2),
                ]);
            }
        });

        DB::table('delivery_fee_rules')->where('is_active', true)->update([
            'base_fee' => 1.50,
            'price_per_km' => 0.80,
            'min_fee' => 1.50,
        ]);
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['platform_fee', 'merchant_commission', 'driver_earnings']);
        });
    }
};
