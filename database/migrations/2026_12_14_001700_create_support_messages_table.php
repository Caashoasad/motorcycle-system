<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 17. SUPPORT MESSAGES — user tickets answered by admins.
        Schema::create('support_messages', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('subject', 200);
            $table->text('message');

            $table->enum('status', ['open', 'in_progress', 'resolved', 'closed'])->default('open');

            $table->text('admin_response')->nullable();

            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->index('status', 'idx_support_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_messages');
    }
};
