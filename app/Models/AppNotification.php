<?php

namespace App\Models;

use App\Enums\NotificationType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Row in the project's `notifications` table (in-app + SMS log).
 * Named AppNotification to avoid confusion with Laravel's Notification classes.
 */
#[Fillable(['user_id', 'title', 'message', 'notification_type', 'channel', 'is_read', 'sent_at'])]
class AppNotification extends Model
{
    protected $table = 'notifications';

    /** The table has created_at only. */
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'notification_type' => NotificationType::class,
            'is_read' => 'boolean',
            'sent_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeUnread(Builder $query): Builder
    {
        return $query->where('is_read', false);
    }
}
