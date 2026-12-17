<?php

use App\Support\Database\CheckConstraint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 9. DELIVERIES — one delivery job per order, with driver and timeline.
        Schema::create('deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained('orders')->cascadeOnDelete();
            $table->foreignId('driver_id')->nullable()->constrained('users')->nullOnDelete();

            $table->dateTime('assigned_at')->nullable();
            $table->dateTime('accepted_at')->nullable();
            $table->dateTime('picked_up_at')->nullable();
            $table->dateTime('delivered_at')->nullable();

            $table->decimal('distance_km', 10, 2)->nullable();

            $table->enum('delivery_status', [
                'pending', 'assigned', 'accepted', 'picked_up',
                'on_the_way', 'delivered', 'failed', 'cancelled',
            ])->default('pending');

            $table->text('failure_reason')->nullable();

            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->index(['driver_id', 'delivery_status'], 'idx_delivery_driver');
        });

        CheckConstraint::add('deliveries', [
            'chk_deliveries_distance' => 'distance_km IS NULL OR distance_km >= 0',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('deliveries');
    }
};
