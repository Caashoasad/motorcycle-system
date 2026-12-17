<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DriverCurrentLocation;
use App\Services\Delivery\LocationTracker;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

/** Live map of every driver who shared a position recently, and the job each is on. */
class TrackingController extends Controller
{
    /** Positions older than this are treated as stale and hidden. */
    private const FRESH_MINUTES = 30;

    public function index(): View
    {
        return view('admin.tracking.index', ['freshMinutes' => self::FRESH_MINUTES]);
    }

    public function data(): JsonResponse
    {
        $locations = DriverCurrentLocation::query()
            ->where('updated_at', '>=', now()->subMinutes(self::FRESH_MINUTES))
            ->whereHas('driver.driverProfile', fn (Builder $p) => $p->where('availability', '!=', 'offline'))
            ->with(['driver:id,full_name,phone', 'driver.driverProfile:id,user_id,availability,motorcycle_plate',
                'delivery' => fn ($d) => $d->whereIn('delivery_status', LocationTracker::TRACKABLE),
                'delivery.order:id,order_number,delivery_address,delivery_latitude,delivery_longitude,status'])
            ->get();

        return response()->json([
            'center' => [(float) config('mdms.market.latitude'), (float) config('mdms.market.longitude')],
            'drivers' => $locations->map(fn (DriverCurrentLocation $l) => [
                'id' => $l->driver_id,
                'name' => $l->driver->full_name,
                'phone' => $l->driver->phone,
                'plate' => $l->driver->driverProfile?->motorcycle_plate,
                'availability' => $l->driver->driverProfile?->availability?->value,
                'lat' => (float) $l->latitude,
                'lng' => (float) $l->longitude,
                'speed' => $l->speed_kmh !== null ? (float) $l->speed_kmh : null,
                'updated_human' => $l->updated_at?->diffForHumans(),
                'job' => $l->delivery?->order ? [
                    'order_number' => $l->delivery->order->order_number,
                    'url' => route('admin.orders.show', $l->delivery->order),
                    'status' => $l->delivery->delivery_status->label(),
                    'to' => $l->delivery->order->delivery_address,
                    'to_lat' => $l->delivery->order->delivery_latitude !== null ? (float) $l->delivery->order->delivery_latitude : null,
                    'to_lng' => $l->delivery->order->delivery_longitude !== null ? (float) $l->delivery->order->delivery_longitude : null,
                ] : null,
            ])->values(),
            'generated_at' => now()->format('H:i:s'),
        ]);
    }
}
