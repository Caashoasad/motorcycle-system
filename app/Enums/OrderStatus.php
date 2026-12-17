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
}
