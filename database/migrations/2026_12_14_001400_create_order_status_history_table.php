<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 14. ORDER STATUS HISTORY — audit trail of every order status change.
        Schema::create('order_status_history', function (Blueprint $table) {
            $table->id();

            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('status', 50);

            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('description')->nullable();

            $table->timestamp('created_at')->useCurrent();

            $table->index(['order_id', 'created_at'], 'idx_order_history');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_status_history');
    }
};
