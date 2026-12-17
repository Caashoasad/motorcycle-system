<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('addresses', function (Blueprint $table) {
            $table->enum('district', ['bandar_qaasim', 'baalade', 'burcad', 'biyo_kulule'])->nullable()->after('full_address');
            $table->index('district', 'idx_address_district');
        });

        Schema::table('driver_profiles', function (Blueprint $table) {
            $table->enum('district', ['bandar_qaasim', 'baalade', 'burcad', 'biyo_kulule'])->nullable()->after('motorcycle_model');
            $table->index('district', 'idx_driver_district');
        });

        Schema::table('merchants', function (Blueprint $table) {
            $table->enum('district', ['bandar_qaasim', 'baalade', 'burcad', 'biyo_kulule'])->nullable()->after('address');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->enum('pickup_district', ['bandar_qaasim', 'baalade', 'burcad', 'biyo_kulule'])->nullable()->after('pickup_address');
            $table->enum('delivery_district', ['bandar_qaasim', 'baalade', 'burcad', 'biyo_kulule'])->nullable()->after('delivery_address');
            $table->index('delivery_district', 'idx_order_delivery_district');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('idx_order_delivery_district');
            $table->dropColumn(['pickup_district', 'delivery_district']);
        });
        Schema::table('merchants', function (Blueprint $table) {
            $table->dropColumn('district');
        });
        Schema::table('driver_profiles', function (Blueprint $table) {
            $table->dropIndex('idx_driver_district');
            $table->dropColumn('district');
        });
        Schema::table('addresses', function (Blueprint $table) {
            $table->dropIndex('idx_address_district');
            $table->dropColumn('district');
        });
    }
};
