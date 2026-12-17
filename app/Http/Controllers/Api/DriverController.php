<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Delivery;
use App\Services\Delivery\DeliveryWorkflow;
use App\Services\Delivery\LocationTracker;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DriverController extends Controller
{
    public function deliveries(Request $request): JsonResponse
    {
        abort_unless($request->user()->hasRole('driver'), 403);

        $deliveries = Delivery::where('driver_id', $request->user()->id)
            ->with(['order.merchant:id,shop_name,address', 'order.customer:id,full_name,phone'])
            ->latest('assigned_at')
            ->get();

        return response()->json(['deliveries' => $deliveries]);
    }

    public function location(Request $request, LocationTracker $tracker): JsonResponse
    {
        abort_unless($request->user()->hasRole('driver'), 403);

        $data = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'heading' => ['nullable', 'numeric', 'between:-360,360'],
            'speed_kmh' => ['nullable', 'numeric', 'min:0'],
        ]);

        $delivery = $tracker->record(
            $request->user(),
            (float) $data['latitude'],
            (float) $data['longitude'],
            isset($data['heading']) ? (float) $data['heading'] : null,
            isset($data['speed_kmh']) ? (float) $data['speed_kmh'] : null,
        );

        return response()->json([
            'tracked' => true,
            'delivery_id' => $delivery?->id,
        ]);
    }

    public function transition(Request $request, Delivery $delivery, string $action, DeliveryWorkflow $workflow): JsonResponse
    {
        abort_unless($delivery->driver_id === $request->user()->id, 404);

        if ($action === 'reject' || $action === 'fail') {
            $data = $request->validate([
                'reason' => [$action === 'fail' ? 'required' : 'nullable', 'string', 'max:300'],
            ]);
            if ($action === 'reject') {
                $workflow->reject($delivery, $request->user(), $data['reason'] ?? null);
            } else {
                $workflow->failDelivery($delivery, $request->user(), $data['reason']);
            }
        } else {
            $method = match ($action) {
                'accept' => 'accept',
                'pickup' => 'pickUp',
                'on-the-way' => 'onTheWay',
                'deliver' => 'deliver',
            };
            $workflow->{$method}($delivery, $request->user());
        }

        return response()->json(['message' => 'Delivery state updated', 'delivery' => $delivery->fresh()]);
    }
}
