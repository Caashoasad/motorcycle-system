<?php

namespace App\Services;

use App\Enums\NotificationType;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\AppNotification;
use App\Models\User;
use Illuminate\Support\Str;

/** Writes in-app notifications to the project's `notifications` table. */
class Notifier
{
    public function send(int $userId, string $title, string $message, NotificationType $type = NotificationType::System): AppNotification
    {
        return AppNotification::create([
            'user_id' => $userId,
            'title' => Str::limit($title, 150, ''),
            'message' => $message,
            'notification_type' => $type,
            'channel' => 'app',
            'sent_at' => now(),
        ]);
    }

    /** Tells every active admin. */
    public function sendToAdmins(string $title, string $message, NotificationType $type = NotificationType::System): void
    {
        User::role(UserRole::Admin)->where('status', UserStatus::Active->value)->pluck('id')
            ->each(fn (int $adminId) => $this->send($adminId, $title, $message, $type));
    }
}
