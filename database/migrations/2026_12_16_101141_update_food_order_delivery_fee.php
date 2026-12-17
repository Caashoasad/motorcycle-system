<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('delivery_fee_rules')
            ->where('service_type', 'food_order')
            ->where('base_fee', 1)
            ->where('price_per_km', 0.25)
            ->where('min_fee', 1)
            ->update(['price_per_km' => 0.50]);
    }

    public function down(): void
    {
        DB::table('delivery_fee_rules')
            ->where('service_type', 'food_order')
            ->where('base_fee', 1)
            ->where('price_per_km', 0.50)
            ->where('min_fee', 1)
            ->update(['price_per_km' => 0.25]);
    }
};
