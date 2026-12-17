<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabels;

enum DeliveryStatus: string
{
    use HasLabels;

    case Pending = 'pending';
    case Assigned = 'assigned';
    case Accepted = 'accepted';
    case PickedUp = 'picked_up';
    case OnTheWay = 'on_the_way';
    case Delivered = 'delivered';
    case Failed = 'failed';
    case Cancelled = 'cancelled';

    public function badge(): string
    {
        return match ($this) {
            self::Pending => 'secondary',
            self::Assigned, self::Accepted => 'info',
            self::PickedUp, self::OnTheWay => 'warning',
            self::Delivered => 'success',
            self::Failed, self::Cancelled => 'danger',
        };
    }
}
