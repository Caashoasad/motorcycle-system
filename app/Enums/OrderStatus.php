<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabels;

enum OrderStatus: string
{
    use HasLabels;

    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Preparing = 'preparing';
    case Ready = 'ready';
    case Assigned = 'assigned';
    case PickedUp = 'picked_up';
    case OnTheWay = 'on_the_way';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    public function badge(): string
    {
        return match ($this) {
            self::Pending => 'secondary',
            self::Confirmed, self::Preparing, self::Ready => 'info',
            self::Assigned, self::PickedUp, self::OnTheWay => 'warning',
            self::Delivered => 'success',
            self::Cancelled => 'danger',
        };
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::Delivered, self::Cancelled], true);
    }

    /** Bootstrap Icons class. */
    public function icon(): string
    {
        return match ($this) {
            self::Pending => 'bi-hourglass-split',
            self::Confirmed => 'bi-check2-circle',
            self::Preparing => 'bi-fire',
            self::Ready => 'bi-bag-check',
            self::Assigned => 'bi-person-check',
            self::PickedUp => 'bi-box-arrow-up',
            self::OnTheWay => 'bi-scooter',
            self::Delivered => 'bi-check2-all',
            self::Cancelled => 'bi-x-circle',
        };
    }
}
