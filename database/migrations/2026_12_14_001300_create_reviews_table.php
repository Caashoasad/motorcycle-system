<?php

use App\Support\Database\CheckConstraint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 13. REVIEWS AND RATINGS — one review per customer per order.
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();

            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('users');

            $table->foreignId('driver_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('merchant_id')->nullable()->constrained('merchants')->nullOnDelete();

            $table->tinyInteger('driver_rating')->nullable();
            $table->tinyInteger('merchant_rating')->nullable();

            $table->text('comment')->nullable();

            $table->timestamp('created_at')->useCurrent();

            $table->unique(['customer_id', 'order_id'], 'uq_review_customer_order');
        });

        CheckConstraint::add('reviews', [
            'chk_reviews_driver_rating' => 'driver_rating IS NULL OR driver_rating BETWEEN 1 AND 5',
            'chk_reviews_merchant_rating' => 'merchant_rating IS NULL OR merchant_rating BETWEEN 1 AND 5',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
