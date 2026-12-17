<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabels;

enum UserStatus: string
{
    use HasLabels;

    case Active = 'active';
    case Inactive = 'inactive';
    case Blocked = 'blocked';

    public function badge(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Inactive => 'secondary',
            self::Blocked => 'danger',
        };
    }
}
