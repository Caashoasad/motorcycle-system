<?php

namespace App\Http\Controllers\Driver;

use App\Enums\ApprovalStatus;
use App\Enums\DriverAvailability;
use App\Http\Controllers\Controller;
use App\Services\Delivery\LocationTracker;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Receives GPS fixes from the driver's browser (navigator.geolocation). */
class LocationController extends Controller
{
    public function store(Request $request, LocationTracker $tracker): JsonResponse
    {
        $data = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'heading' => ['nullable', 'numeric'],
            'speed_kmh' => ['nullable', 'numeric', 'min:0', 'max:300'],
        ]);

        $profile = $request->user()->driverProfile;

        // Offline or unverified drivers are not tracked.
        if (! $profile || $profile->verification_status !== ApprovalStatus::Approved
            || $profile->availability === DriverAvailability::Offline) {
            return response()->json(['tracked' => false, 'reason' => 'offline'], 409);
        }

        $delivery = $tracker->record($request->user(), (float) $data['latitude'], (float) $data['longitude'],
            isset($data['heading']) ? (float) $data['heading'] : null,
            isset($data['speed_kmh']) ? (float) $data['speed_kmh'] : null);

        return response()->json(['tracked' => true, 'delivery_id' => $delivery?->id]);
    }
}
