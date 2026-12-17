<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 6. CUSTOMER ADDRESSES — saved pickup/delivery locations.
        Schema::create('addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('address_name', 100)->nullable();
            $table->text('full_address');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestamp('created_at')->useCurrent();

            // The foreign key's own index already covers user_id; name it as in the SQL design.
            $table->index('user_id', 'idx_address_user');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('addresses');
    }
};
