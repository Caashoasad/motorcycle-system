<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // What a customer can choose from; null means the product has no such choice.
        Schema::table('products', function (Blueprint $table) {
            $table->json('sizes')->nullable();
            $table->json('colors')->nullable();
        });

        // What was chosen, kept with the order like the name and price.
        Schema::table('order_items', function (Blueprint $table) {
            $table->string('size', 30)->nullable();
            $table->string('color', 30)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('order_items', fn (Blueprint $table) => $table->dropColumn(['size', 'color']));
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn(['sizes', 'colors']));
    }
};
