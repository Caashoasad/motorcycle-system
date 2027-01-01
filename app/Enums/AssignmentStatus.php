<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabels;

enum AssignmentStatus: string
{
    use HasLabels;

    case Assigned = 'assigned';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';

    public function badge(): string
    {
        return match ($this) {
            self::Assigned => 'info',
            self::Accepted => 'success',
            self::Rejected => 'danger',
            self::Cancelled => 'secondary',
        };
    }

    /** Bootstrap Icons class. */
    public function icon(): string
    {
        return match ($this) {
            self::Assigned => 'bi-person-check',
            self::Accepted => 'bi-hand-thumbs-up',
            self::Rejected => 'bi-hand-thumbs-down',
            self::Cancelled => 'bi-x-circle',
        };
    }
}
