<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabels;

enum SupportStatus: string
{
    use HasLabels;

    case Open = 'open';
    case InProgress = 'in_progress';
    case Resolved = 'resolved';
    case Closed = 'closed';

    public function badge(): string
    {
        return match ($this) {
            self::Open => 'warning',
            self::InProgress => 'info',
            self::Resolved => 'success',
            self::Closed => 'secondary',
        };
    }

    /** Bootstrap Icons class. */
    public function icon(): string
    {
        return match ($this) {
            self::Open => 'bi-envelope-open',
            self::InProgress => 'bi-chat-dots',
            self::Resolved => 'bi-check2-circle',
            self::Closed => 'bi-lock',
        };
    }
}
