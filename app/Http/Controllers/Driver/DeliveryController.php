<?php

namespace App\Http\Controllers\Driver;

use App\Http\Controllers\Controller;
use App\Models\Delivery;
use App\Services\Delivery\DeliveryWorkflow;
use App\Services\Delivery\LocationTracker;
use Illuminate\Http\JsonResponse;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** A driver's jobs: list, details, and the accept → pick up → on the way → delivered steps. */
class DeliveryController extends Controller
{
    /** URL action => [workflow method, success message]. */
    public const ACTIONS = [
        'accept' => ['accept', 'Job accepted. Head to the pickup point.'],
        'reject' => ['reject', 'Job declined. The dispatcher has been told.'],
        'pickup' => ['pickUp', 'Marked as picked up.'],
        'on-the-way' => ['onTheWay', 'The customer knows you are on the way.'],
        'deliver' => ['deliver', 'Delivered. Great job!'],
        'fail' => ['failDelivery', 'Reported. The customer and the dispatcher have been told.'],
    ];

    public function index(Request $request): View
    {
        $driver = $request->user();
        $base = Delivery::where('driver_id', $driver->id)
            ->with(['order', 'order.merchant:id,shop_name,address']);

        return view('driver.deliveries.index', [
            'active' => (clone $base)->whereIn('delivery_status', DeliveryWorkflow::ACTIVE_DELIVERY)->latest('assigned_at')->get(),
            'history' => (clone $base)->whereNotIn('delivery_status', DeliveryWorkflow::ACTIVE_DELIVERY)
                ->latest('updated_at')->paginate(15),
        ]);
    }

    public function show(Request $request, Delivery $delivery): View
    {
        $this->authorizeDriver($request, $delivery);
        $delivery->load(['order.items', 'order.merchant', 'order.customer:id,full_name', 'order.payments']);

        return view('driver.deliveries.show', ['delivery' => $delivery, 'order' => $delivery->order]);
    }

    public function tracking(Request $request, Delivery $delivery, LocationTracker $tracker): JsonResponse
    {
        $this->authorizeDriver($request, $delivery);

        return response()->json($tracker->orderPayload($delivery->order));
    }

    public function transition(Request $request, Delivery $delivery, string $action, DeliveryWorkflow $workflow): RedirectResponse
    {
        $this->authorizeDriver($request, $delivery);
        [$method, $message] = self::ACTIONS[$action];

        if ($action === 'reject') {
            $reason = $request->validate(['reason' => ['nullable', 'string', 'max:300']])['reason'] ?? null;
            $workflow->reject($delivery, $request->user(), $reason);

            // The job is no longer theirs, so its page would 404.
            return redirect()->route('driver.dashboard')->with('status', __($message));
        }

        if ($action === 'fail') {
            $reason = $request->validate(['reason' => ['required', 'string', 'max:300']],
                ['reason.required' => __('Tell us what went wrong.')])['reason'];
            $workflow->failDelivery($delivery, $request->user(), $reason);

            return back()->with('status', __($message));
        }

        $workflow->{$method}($delivery, $request->user());

        return back()->with('status', __($message));
    }

    private function authorizeDriver(Request $request, Delivery $delivery): void
    {
        abort_unless($delivery->driver_id === $request->user()->id, 404);
    }
}
