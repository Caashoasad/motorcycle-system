<?php

use App\Support\Database\CheckConstraint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 10A. DRIVER CURRENT LOCATIONS — one row per driver, upserted on each GPS ping.
        Schema::create('driver_current_locations', function (Blueprint $table) {
            $table->foreignId('driver_id')->primary()->constrained('users')->cascadeOnDelete();
            $table->foreignId('delivery_id')->nullable()->constrained('deliveries')->nullOnDelete();

            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->smallInteger('heading')->nullable();
            $table->decimal('speed_kmh', 6, 2)->nullable();

            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->index(['latitude', 'longitude'], 'idx_current_coords');
        });

        CheckConstraint::add('driver_current_locations', [
            'chk_dcl_heading' => 'heading IS NULL OR heading BETWEEN 0 AND 360',
            'chk_dcl_speed' => 'speed_kmh IS NULL OR speed_kmh >= 0',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('driver_current_locations');
    }
};
