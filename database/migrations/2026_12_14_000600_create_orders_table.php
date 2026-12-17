<?php

use App\Support\Database\CheckConstraint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 7. ORDERS — merchant orders (food/shopping) and on-demand jobs (parcel/pickup).
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 50)->unique();

            $table->foreignId('customer_id')->constrained('users');
            $table->foreignId('merchant_id')->nullable()->constrained('merchants')->nullOnDelete();

            $table->enum('order_type', ['food_order', 'shopping_order', 'parcel_delivery', 'personal_pickup']);

            $table->text('pickup_address');
            $table->decimal('pickup_latitude', 10, 7)->nullable();
            $table->decimal('pickup_longitude', 10, 7)->nullable();

            $table->text('delivery_address');
            $table->decimal('delivery_latitude', 10, 7)->nullable();
            $table->decimal('delivery_longitude', 10, 7)->nullable();

            $table->string('pickup_contact_name', 150)->nullable();
            $table->string('pickup_contact_phone', 30)->nullable();
            $table->string('delivery_contact_name', 150)->nullable();
            $table->string('delivery_contact_phone', 30)->nullable();

            $table->decimal('subtotal', 10, 2)->default(0);
            $table->decimal('delivery_fee', 10, 2)->default(0);
            $table->decimal('total_amount', 10, 2)->default(0);

            $table->text('notes')->nullable();

            $table->enum('status', [
                'pending', 'confirmed', 'preparing', 'ready', 'assigned',
                'picked_up', 'on_the_way', 'delivered', 'cancelled',
            ])->default('pending');

            $table->dateTime('delivered_at')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('cancelled_at')->nullable();

            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->index(['customer_id', 'status'], 'idx_customer_orders');
            $table->index(['merchant_id', 'status'], 'idx_merchant_orders');
            $table->index('status', 'idx_order_status');
            $table->index('created_at', 'idx_order_date');
        });

        CheckConstraint::add('orders', [
            'chk_orders_subtotal' => 'subtotal >= 0',
            'chk_orders_delivery_fee' => 'delivery_fee >= 0',
            'chk_orders_total_amount' => 'total_amount >= 0',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
