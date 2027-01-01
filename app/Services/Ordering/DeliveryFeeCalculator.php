<?php

namespace App\Services\Ordering;

use App\Enums\OrderType;
use App\Models\DeliveryFeeRule;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Prices a delivery from the active delivery_fee_rules row for the service type.
 *
 * Distance is the straight-line (haversine) distance between pickup and drop-off
 * when both have coordinates. Without coordinates the distance is unknown and the
 * fee falls back to max(base_fee, min_fee); the distance is then stored as null.
 */
class DeliveryFeeCalculator
{
    private const EARTH_RADIUS_KM = 6371.0;

    /** @return array{fee: float, distance_km: ?float, rule_id: int} */
    public function quote(OrderType $type, ?float $fromLat, ?float $fromLng, ?float $toLat, ?float $toLng): array
    {
        $rule = DeliveryFeeRule::currentFor($type)
            ?? throw new RuntimeException("No active delivery fee rule for {$type->value}.");

        $distance = $this->distanceKm($fromLat, $fromLng, $toLat, $toLng);
        $maxDistance = (float) config('mdms.market.max_delivery_km', 25);

        if ($distance !== null && $distance > $maxDistance) {
            throw ValidationException::withMessages([
                'address' => __('Delivery is available only within :km km. Please choose an address within the service area.', ['km' => $maxDistance]),
            ]);
        }

        $includedDistance = 4.0;

        return [
            'fee' => $rule->feeFor($distance ?? 0, $includedDistance),
            'distance_km' => $distance,
            'rule_id' => $rule->id,
        ];
    }

    public function distanceKm(?float $lat1, ?float $lng1, ?float $lat2, ?float $lng2): ?float
    {
        if ($lat1 === null || $lng1 === null || $lat2 === null || $lng2 === null) {
            return null;
        }

        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return round(2 * self::EARTH_RADIUS_KM * asin(min(1, sqrt($a))), 2);
    }
}
