<?php

namespace App\Services\Delivery;

use App\Models\Delivery;
use App\Models\DriverCurrentLocation;
use App\Models\DriverLocation;
use App\Models\Order;
use App\Models\User;

/**
 * Stores driver GPS fixes and builds the JSON the tracking maps read.
 *
 * driver_current_locations keeps one row per driver (latest fix, for the live
 * maps); driver_locations keeps the trail of a delivery, at most one point
 * every MIN_SECONDS so a phone that reports every second doesn't flood the table.
 */
class LocationTracker
{
    /** Delivery states in which the driver's position is shared with the customer. */
    public const TRACKABLE = ['accepted', 'picked_up', 'on_the_way'];

    private const MIN_SECONDS = 10;

    public function record(User $driver, float $lat, float $lng, ?float $heading = null, ?float $speedKmh = null): ?Delivery
    {
        $delivery = Delivery::where('driver_id', $driver->id)
            ->whereIn('delivery_status', self::TRACKABLE)
            ->latest('accepted_at')
            ->first();

        $current = DriverCurrentLocation::firstOrNew(['driver_id' => $driver->id]);
        $current->fill([
            'delivery_id' => $delivery?->id,
            'latitude' => $lat,
            'longitude' => $lng,
            'heading' => $heading === null ? null : (int) round(fmod(fmod($heading, 360) + 360, 360)) % 360,
            'speed_kmh' => $speedKmh === null ? null : max(0, round($speedKmh, 2)),
        ]);
        // Always bump the time, even when standing still, so "last seen" stays honest.
        $current->updated_at = now();
        $current->save();

        if ($delivery) {
            $last = DriverLocation::where('delivery_id', $delivery->id)->latest('recorded_at')->value('recorded_at');

            if (! $last || now()->diffInSeconds($last, true) >= self::MIN_SECONDS) {
                DriverLocation::create([
                    'driver_id' => $driver->id, 'delivery_id' => $delivery->id,
                    'latitude' => $lat, 'longitude' => $lng, 'recorded_at' => now(),
                ]);
            }
        }

        return $delivery;
    }

    /** Everything a map needs to show one order: both ends, the driver now, and the trail. */
    public function orderPayload(Order $order): array
    {
        $order->loadMissing(['delivery.driver:id,full_name', 'merchant:id,latitude,longitude']);
        $delivery = $order->delivery;
        $status = $delivery?->delivery_status->value;

        $driver = null;
        if ($delivery?->driver_id && in_array($status, self::TRACKABLE, true)) {
            $loc = DriverCurrentLocation::find($delivery->driver_id);
            $driver = $loc ? [
                'name' => $delivery->driver->full_name,
                'lat' => (float) $loc->latitude,
                'lng' => (float) $loc->longitude,
                'heading' => $loc->heading,
                'speed' => $loc->speed_kmh !== null ? (float) $loc->speed_kmh : null,
                'updated_at' => $loc->updated_at?->toIso8601String(),
                'updated_human' => $loc->updated_at?->diffForHumans(),
            ] : ['name' => $delivery->driver->full_name, 'lat' => null, 'lng' => null];
        }

        $trail = $delivery
            ? DriverLocation::where('delivery_id', $delivery->id)->orderBy('recorded_at')->limit(500)
                ->get(['latitude', 'longitude'])->map(fn ($p) => [(float) $p->latitude, (float) $p->longitude])->all()
            : [];

        return [
            'order_status' => $order->status->value,
            'order_status_label' => $order->status->label(),
            'delivery_status' => $status,
            'live' => in_array($status, self::TRACKABLE, true),
            'pickup' => $this->point($order->pickup_latitude ?? $order->merchant?->latitude, $order->pickup_longitude ?? $order->merchant?->longitude, $order->pickup_address),
            'dropoff' => $this->point($order->delivery_latitude, $order->delivery_longitude, $order->delivery_address),
            'driver' => $driver,
            'trail' => $trail,
            'center' => [(float) config('mdms.market.latitude'), (float) config('mdms.market.longitude')],
        ];
    }

    private function point($lat, $lng, ?string $label): ?array
    {
        return ($lat !== null && $lng !== null) ? ['lat' => (float) $lat, 'lng' => (float) $lng, 'label' => $label] : null;
    }
}
