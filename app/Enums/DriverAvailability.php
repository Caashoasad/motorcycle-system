<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabels;

enum DriverAvailability: string
{
    use HasLabels;

    case Available = 'available';
    case Busy = 'busy';
    case Offline = 'offline';

    public function badge(): string
    {
        return match ($this) {
            self::Available => 'success',
            self::Busy => 'warning',
            self::Offline => 'secondary',
        };
    }

    /** Bootstrap Icons class. */
    public function icon(): string
    {
        return match ($this) {
            self::Available => 'bi-broadcast',
            self::Busy => 'bi-scooter',
            self::Offline => 'bi-moon-stars',
        };
    }
}
