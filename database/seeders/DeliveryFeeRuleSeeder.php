<?php

namespace Database\Seeders;

use App\Enums\OrderType;
use App\Models\DeliveryFeeRule;
use Illuminate\Database\Seeder;

/**
 * Default pricing from motorcycle.sql (USD). Idempotent: only inserts a rule for a
 * service type that has no rule yet, so re-seeding never duplicates or overwrites
 * prices an admin has changed.
 */
class DeliveryFeeRuleSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            OrderType::FoodOrder->value => ['base_fee' => 1.50, 'price_per_km' => 0.80, 'min_fee' => 1.50],
            OrderType::ShoppingOrder->value => ['base_fee' => 1.50, 'price_per_km' => 0.80, 'min_fee' => 1.50],
            OrderType::ParcelDelivery->value => ['base_fee' => 1.50, 'price_per_km' => 0.80, 'min_fee' => 1.50],
            OrderType::PersonalPickup->value => ['base_fee' => 1.50, 'price_per_km' => 0.80, 'min_fee' => 1.50],
        ];

        foreach ($defaults as $serviceType => $fees) {
            if (DeliveryFeeRule::where('service_type', $serviceType)->exists()) {
                continue;
            }

            DeliveryFeeRule::create($fees + [
                'service_type' => $serviceType,
                'effective_from' => now(),
                'is_active' => true,
            ]);
        }
    }
}
