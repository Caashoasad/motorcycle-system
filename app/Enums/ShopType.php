<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabels;

enum ShopType: string
{
    use HasLabels;

    case Restaurant = 'restaurant';
    case Shop = 'shop';

    /** Bootstrap Icons class. */
    public function icon(): string
    {
        return match ($this) {
            self::Restaurant => 'bi-egg-fried',
            self::Shop => 'bi-basket',
        };
    }
}
