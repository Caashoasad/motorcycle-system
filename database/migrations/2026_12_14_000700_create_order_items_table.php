<?php

use App\Support\Database\CheckConstraint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 8. ORDER ITEMS — product name/price snapshot at order time.
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            // RESTRICT: products are archived (soft-deleted), never hard-deleted once ordered.
            $table->foreignId('product_id')->constrained('products');

            $table->string('product_name', 150);
            $table->integer('quantity');
            $table->decimal('unit_price', 10, 2);
            $table->decimal('subtotal', 10, 2);

            $table->index('order_id', 'idx_order_items');
        });

        CheckConstraint::add('order_items', [
            'chk_order_items_quantity' => 'quantity > 0',
            'chk_order_items_unit_price' => 'unit_price >= 0',
            'chk_order_items_subtotal' => 'subtotal >= 0',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
