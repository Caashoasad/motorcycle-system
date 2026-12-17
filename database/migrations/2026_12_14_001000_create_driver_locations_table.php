<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 10B. DRIVER LOCATIONS — append-only GPS route history.
        Schema::create('driver_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('driver_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('delivery_id')->nullable()->constrained('deliveries')->nullOnDelete();

            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);

            $table->timestamp('recorded_at')->useCurrent();

            $table->index(['driver_id', 'recorded_at'], 'idx_driver_location');
            $table->index(['delivery_id', 'recorded_at'], 'idx_delivery_location');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('driver_locations');
    }
};
