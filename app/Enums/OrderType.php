<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabels;

enum OrderType: string
{
    use HasLabels;

    case FoodOrder = 'food_order';
    case ShoppingOrder = 'shopping_order';
    case ParcelDelivery = 'parcel_delivery';
    case PersonalPickup = 'personal_pickup';

    /** Food and shopping orders come from a merchant; the others are on-demand jobs. */
    public function requiresMerchant(): bool
    {
        return in_array($this, [self::FoodOrder, self::ShoppingOrder], true);
    }

    /** Bootstrap Icons class. */
    public function icon(): string
    {
        return match ($this) {
            self::FoodOrder => 'bi-egg-fried',
            self::ShoppingOrder => 'bi-basket',
            self::ParcelDelivery => 'bi-box-seam',
            self::PersonalPickup => 'bi-person-walking',
        };
    }
}
