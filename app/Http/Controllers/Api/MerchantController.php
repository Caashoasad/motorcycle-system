<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Delivery\DeliveryWorkflow;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MerchantController extends Controller
{
    public function orders(Request $request): JsonResponse
    {
        abort_unless($request->user()->hasRole('merchant'), 403);
        abort_unless($request->user()->merchant, 404);

        $orders = Order::where('merchant_id', $request->user()->merchant->id)
            ->with(['customer:id,full_name,phone', 'items', 'delivery', 'payments'])
            ->latest()
            ->paginate(20);

        return response()->json($orders);
    }

    public function transition(Request $request, Order $order, string $action, DeliveryWorkflow $workflow): JsonResponse
    {
        abort_unless($request->user()->hasRole('merchant'), 403);

        if ($action === 'reject') {
            $data = $request->validate(['reason' => ['required', 'string', 'max:300']]);
            $workflow->merchantReject($order, $request->user(), $data['reason']);
        } else {
            match ($action) {
                'confirm' => $workflow->merchantConfirm($order, $request->user()),
                'prepare' => $workflow->merchantPreparing($order, $request->user()),
                'ready' => $workflow->merchantReady($order, $request->user()),
            };
        }

        return response()->json(['message' => 'Order state updated', 'order' => $order->fresh()]);
    }
}
