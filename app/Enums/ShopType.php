<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabels;

enum ShopType: string
{
    use HasLabels;

    case Restaurant = 'restaurant';
    case Shop = 'shop';
}
