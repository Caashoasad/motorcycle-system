<?php

namespace App\Models;

use App\Enums\OrderType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['service_type', 'base_fee', 'price_per_km', 'min_fee', 'effective_from', 'effective_to', 'is_active'])]
class DeliveryFeeRule extends Model
{
    /** The table has created_at only. */
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'service_type' => OrderType::class,
            'base_fee' => 'decimal:2',
            'price_per_km' => 'decimal:2',
            'min_fee' => 'decimal:2',
            'effective_from' => 'datetime',
            'effective_to' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    /** Active rules whose effective window contains "now" (uses idx_fee_rule_lookup). */
    public function scopeCurrent(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where('effective_from', '<=', now())
            ->where(fn (Builder $q) => $q->whereNull('effective_to')->orWhere('effective_to', '>=', now()));
    }

    /** The rule that prices a new order of this type, or null if none is configured. */
    public static function currentFor(OrderType $type): ?self
    {
        return static::query()->current()
            ->where('service_type', $type->value)
            ->orderByDesc('effective_from')
            ->first();
    }

    /** Fee = max(min_fee, base_fee + price_per_km × billable distance), rounded to cents. */
    public function feeFor(float $distanceKm, float $includedDistanceKm = 0): float
    {
        $billableDistance = max(0, $distanceKm - $includedDistanceKm);
        $fee = (float) $this->base_fee + (float) $this->price_per_km * $billableDistance;

        return round(max((float) $this->min_fee, $fee), 2);
    }
}
