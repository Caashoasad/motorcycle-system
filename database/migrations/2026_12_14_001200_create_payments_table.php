<?php

use App\Support\Database\CheckConstraint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 12. PAYMENTS — cash and mobile money (EVC Plus, eDahab, Golis).
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();

            $table->enum('payment_method', ['cash', 'evc_plus', 'edahab', 'golis', 'other']);

            $table->decimal('amount', 10, 2);
            $table->string('transaction_reference', 150)->nullable()->unique();

            $table->enum('payment_status', ['pending', 'paid', 'failed', 'refunded'])->default('pending');

            $table->dateTime('paid_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->index('order_id', 'idx_payment_order');
            $table->index('payment_status', 'idx_payment_status');
        });

        CheckConstraint::add('payments', [
            'chk_payments_amount' => 'amount >= 0',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
