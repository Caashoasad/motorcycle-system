<?php

namespace App\Http\Controllers\Customer;

use App\Enums\OrderType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\DeliveryRequestRequest;
use App\Models\DeliveryFeeRule;
use App\Services\Ordering\OrderPlacer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Parcel delivery and personal pickup: no merchant, two addresses, two phones. */
class DeliveryRequestController extends Controller
{
    private const TYPES = ['parcel_delivery', 'personal_pickup'];

    public function create(Request $request, string $type): View
    {
        abort_unless(in_array($type, self::TYPES, true), 404);
        $orderType = OrderType::from($type);
        $rule = DeliveryFeeRule::currentFor($orderType);

        return view('customer.request', [
            'type' => $orderType,
            'service' => ServiceController::SERVICES[$type],
            'rule' => $rule,
            'addresses' => $request->user()->addresses()->orderByDesc('is_default')->latest('created_at')->get(),
        ]);
    }

    public function store(DeliveryRequestRequest $request, string $type, OrderPlacer $placer): RedirectResponse
    {
        abort_unless(in_array($type, self::TYPES, true), 404);

        $order = $placer->placeDeliveryRequest($request->user(), OrderType::from($type), $request->deliveryData());

        return redirect()->route('customer.orders.show', $order)
            ->with('status', __('Request :order sent. We will assign a driver shortly.', ['order' => $order->order_number]));
    }
}
