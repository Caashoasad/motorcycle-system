<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabels;

enum NotificationType: string
{
    use HasLabels;

    case Order = 'order';
    case Delivery = 'delivery';
    case Payment = 'payment';
    case System = 'system';
}
