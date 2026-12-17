<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabels;

enum UserRole: string
{
    use HasLabels;

    case Admin = 'admin';
    case Customer = 'customer';
    case Driver = 'driver';
    case Merchant = 'merchant';
}
