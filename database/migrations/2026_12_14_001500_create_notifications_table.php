<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * 15. NOTIFICATIONS — the project's own in-app/SMS notification log.
     *
     * Note: this replaces Laravel's built-in UUID "notifications" table, so the
     * framework's `database` notification channel must not be used. The app writes
     * to this table through its own NotificationService (Phase 10).
     */
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();

            $table->string('title', 150);
            $table->text('message');

            $table->enum('notification_type', ['order', 'delivery', 'payment', 'system'])->default('system');
            $table->enum('channel', ['app', 'sms'])->default('app');

            $table->boolean('is_read')->default(false);
            $table->dateTime('sent_at')->nullable();

            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'is_read', 'created_at'], 'idx_user_notifications');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
