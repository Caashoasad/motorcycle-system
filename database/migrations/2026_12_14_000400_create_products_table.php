<?php

use App\Support\Database\CheckConstraint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 5. PRODUCTS — soft-deletable so historical order_items stay intact.
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('merchant_id')->constrained('merchants')->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('product_name', 150);
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2);
            $table->string('image')->nullable();
            $table->enum('availability', ['available', 'unavailable'])->default('available');
            $table->boolean('is_active')->default(true);
            $table->dateTime('deleted_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->index(['merchant_id', 'is_active', 'availability'], 'idx_product_merchant');
            $table->index('category_id', 'idx_product_category');
        });

        CheckConstraint::add('products', [
            'chk_products_price' => 'price >= 0',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
