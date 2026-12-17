<?php

use App\Support\Database\CheckConstraint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 16. DELIVERY FEE RULES — versioned pricing per service type.
        Schema::create('delivery_fee_rules', function (Blueprint $table) {
            $table->id();

            $table->enum('service_type', ['food_order', 'shopping_order', 'parcel_delivery', 'personal_pickup']);

            $table->decimal('base_fee', 10, 2)->default(0);
            $table->decimal('price_per_km', 10, 2)->default(0);
            $table->decimal('min_fee', 10, 2)->default(0);

            $table->dateTime('effective_from')->useCurrent();
            $table->dateTime('effective_to')->nullable();

            $table->boolean('is_active')->default(true);

            $table->timestamp('created_at')->useCurrent();

            $table->index(['service_type', 'is_active', 'effective_from'], 'idx_fee_rule_lookup');
        });

        CheckConstraint::add('delivery_fee_rules', [
            'chk_fee_base' => 'base_fee >= 0',
            'chk_fee_per_km' => 'price_per_km >= 0',
            'chk_fee_min' => 'min_fee >= 0',
            'chk_fee_dates' => 'effective_to IS NULL OR effective_to >= effective_from',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_fee_rules');
    }
};
