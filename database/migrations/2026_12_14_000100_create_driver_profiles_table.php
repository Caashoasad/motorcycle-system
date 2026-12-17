<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 2. DRIVER PROFILES — license and motorcycle details plus dispatch state.
        Schema::create('driver_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('license_number', 100)->unique();
            $table->string('motorcycle_plate', 50)->unique();
            $table->string('motorcycle_model', 100)->nullable();
            $table->enum('availability', ['available', 'busy', 'offline'])->default('offline');
            $table->enum('verification_status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->index(['verification_status', 'availability'], 'idx_driver_dispatch');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('driver_profiles');
    }
};
