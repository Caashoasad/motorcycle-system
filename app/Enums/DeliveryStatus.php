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

    /** Bootstrap Icons class. */
    public function icon(): string
    {
        return match ($this) {
            self::Pending => 'bi-hourglass-split',
            self::Assigned => 'bi-person-check',
            self::Accepted => 'bi-hand-thumbs-up',
            self::PickedUp => 'bi-box-arrow-up',
            self::OnTheWay => 'bi-scooter',
            self::Delivered => 'bi-check2-all',
            self::Failed => 'bi-exclamation-triangle',
            self::Cancelled => 'bi-x-circle',
        };
    }
}
