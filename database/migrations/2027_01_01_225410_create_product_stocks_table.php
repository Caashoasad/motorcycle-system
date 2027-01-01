<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per size/color a shop counts. A product without rows is not counted.
        // Empty strings (not null) mean "no such choice", so the unique index works.
        Schema::create('product_stocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('size', 30)->default('');
            $table->string('color', 30)->default('');
            $table->unsignedInteger('quantity')->default(0);

            $table->unique(['product_id', 'size', 'color'], 'uq_product_stock_choice');
        });

        // Only items taken from counted stock go back to it when an order is cancelled.
        Schema::table('order_items', function (Blueprint $table) {
            $table->boolean('stock_taken')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('order_items', fn (Blueprint $table) => $table->dropColumn('stock_taken'));
        Schema::dropIfExists('product_stocks');
    }
};
