<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabels;

enum PaymentMethod: string
{
    use HasLabels;

    case Cash = 'cash';
    case EvcPlus = 'evc_plus';
    case Edahab = 'edahab';
    case Golis = 'golis';
    case Other = 'other';

    public function englishLabel(): string
    {
        return match ($this) {
            self::Cash => 'Cash on Delivery',
            self::EvcPlus => 'EVC Plus',
            self::Edahab => 'eDahab',
            self::Golis => 'Golis (Sahal)',
            self::Other => 'Other',
        };
    }
}
