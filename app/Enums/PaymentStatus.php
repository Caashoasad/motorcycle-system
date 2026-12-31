<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabels;

enum PaymentStatus: string
{
    use HasLabels;

    case Pending = 'pending';
    case Paid = 'paid';
    case Failed = 'failed';
    case Refunded = 'refunded';

    public function badge(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Paid => 'success',
            self::Failed => 'danger',
            self::Refunded => 'secondary',
        };
    }

    /** Bootstrap Icons class. */
    public function icon(): string
    {
        return match ($this) {
            self::Pending => 'bi-hourglass-split',
            self::Paid => 'bi-cash-stack',
            self::Failed => 'bi-x-circle',
            self::Refunded => 'bi-arrow-counterclockwise',
        };
    }
}
