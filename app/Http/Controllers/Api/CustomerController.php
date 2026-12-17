<?php

namespace App\Http\Controllers\Api;

use App\Enums\OrderType;
use App\Enums\District;
use App\Http\Controllers\Controller;
use App\Models\Merchant;
use App\Models\Order;
use App\Services\Delivery\LocationTracker;
use App\Services\Ordering\OrderPlacer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    public function merchants(): JsonResponse
    {
        return response()->json(Merchant::approved()
            ->withCount(['products' => fn ($query) => $query->orderable()])
            ->with(['products' => fn ($query) => $query->orderable()->limit(20)])
            ->orderBy('shop_name')
            ->get());
    }

    public function merchant(Merchant $merchant): JsonResponse
    {
        abort_unless($merchant->status->value === 'approved', 404);

        return response()->json($merchant->load([
            'products' => fn ($query) => $query->orderable()->with('category'),
        ]));
    }

    public function orders(Request $request): JsonResponse
    {
        abort_unless($request->user()->hasRole('customer'), 403);

        $orders = $request->user()->orders()
            ->with(['merchant:id,shop_name', 'items', 'delivery', 'payments'])
            ->latest()
            ->paginate(20);

        return response()->json($orders);
    }

    public function order(Request $request, Order $order): JsonResponse
    {
        abort_unless($order->customer_id === $request->user()->id, 404);

        return response()->json($order->load([
            'items', 'merchant', 'delivery.driver:id,full_name,phone',
            'payments', 'statusHistory', 'review',
        ]));
    }

    public function tracking(Request $request, Order $order, LocationTracker $tracker): JsonResponse
    {
        abort_unless($order->customer_id === $request->user()->id, 404);

        return response()->json($tracker->orderPayload($order));
    }

    public function deliveryRequest(Request $request, OrderPlacer $placer): JsonResponse
    {
        abort_unless($request->user()->hasRole('customer'), 403);

        $data = $request->validate([
            'order_type' => ['required', Rule::in(['parcel_delivery', 'personal_pickup'])],
            'pickup_address' => ['required', 'string', 'max:500'],
            'pickup_district' => ['required', 'string', Rule::enum(District::class)],
            'pickup_latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'pickup_longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'pickup_contact_name' => ['required', 'string', 'max:150'],
            'pickup_contact_phone' => ['required', 'string', 'max:30'],
            'delivery_address' => ['required', 'string', 'max:500'],
            'delivery_district' => ['required', 'string', Rule::enum(District::class)],
            'delivery_latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'delivery_longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'delivery_contact_name' => ['required', 'string', 'max:150'],
            'delivery_contact_phone' => ['required', 'string', 'max:30'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'payment_method' => ['required', Rule::in(['cash', 'evc_plus', 'edahab', 'golis', 'other'])],
        ]);

        $order = $placer->placeDeliveryRequest($request->user(), OrderType::from($data['order_type']), [
            'pickup_address' => $data['pickup_address'],
            'pickup_district' => $data['pickup_district'],
            'pickup_latitude' => $data['pickup_latitude'] ?? null,
            'pickup_longitude' => $data['pickup_longitude'] ?? null,
            'pickup_contact_name' => $data['pickup_contact_name'],
            'pickup_contact_phone' => $data['pickup_contact_phone'],
            'address' => $data['delivery_address'],
            'district' => $data['delivery_district'],
            'latitude' => $data['delivery_latitude'] ?? null,
            'longitude' => $data['delivery_longitude'] ?? null,
            'contact_name' => $data['delivery_contact_name'],
            'contact_phone' => $data['delivery_contact_phone'],
            'notes' => $data['notes'] ?? null,
            'payment_method' => $data['payment_method'],
        ]);

        return response()->json($order->load(['delivery', 'payments', 'statusHistory']), 201);
    }
}
