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

    /** One sentence telling the customer what is happening now. */
    public function customerMessage(bool $fromShop): string
    {
        return match ($this) {
            self::Pending => $fromShop ? __('Waiting for the shop to confirm your order.') : __('We are looking for a driver.'),
            self::Confirmed => __('The shop accepted your order and will start on it soon.'),
            self::Preparing => __('The shop is preparing your order.'),
            self::Ready => __('Your order is ready. A driver will collect it.'),
            self::Assigned => $fromShop ? __('A driver is going to the shop to collect your order.') : __('A driver is on the way to the pickup point.'),
            self::PickedUp => __('The driver has collected it.'),
            self::OnTheWay => __('The driver is on the way to you. Keep your phone nearby.'),
            self::Delivered => __('Your order has arrived. Thank you for using OOGGO.'),
            self::Cancelled => __('This order was cancelled.'),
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
