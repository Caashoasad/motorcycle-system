<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabels;

enum District: string
{
    use HasLabels;

    case BandarQaasim = 'bandar_qaasim';
    case Baalade = 'baalade';
    case Burcad = 'burcad';
    case BiyoKulule = 'biyo_kulule';
}
