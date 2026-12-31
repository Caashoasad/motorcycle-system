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

    /** Bootstrap Icons class. */
    public function icon(): string
    {
        return match ($this) {
            self::Admin => 'bi-shield-check',
            self::Customer => 'bi-person',
            self::Driver => 'bi-scooter',
            self::Merchant => 'bi-shop',
        };
    }
}
