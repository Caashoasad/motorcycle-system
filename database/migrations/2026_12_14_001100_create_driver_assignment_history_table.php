<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 11. DRIVER ASSIGNMENT HISTORY — every assign/accept/reject/cancel event.
        Schema::create('driver_assignment_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_id')->constrained('deliveries')->cascadeOnDelete();
            $table->foreignId('driver_id')->constrained('users');
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();

            $table->enum('assignment_status', ['assigned', 'accepted', 'rejected', 'cancelled'])->default('assigned');

            $table->timestamp('assigned_at')->useCurrent();

            $table->index('delivery_id', 'idx_assignment_delivery');
            $table->index('driver_id', 'idx_assignment_driver');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('driver_assignment_history');
    }
};
