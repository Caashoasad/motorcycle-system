<?php

namespace App\Http\Controllers\Customer;

use App\Enums\DeliveryStatus;
use App\Enums\NotificationType;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Review;
use App\Services\Notifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Things a customer can do to their own order: cancel it (while pending) and review it (once delivered). */
class OrderActionController extends Controller
{
    public function cancel(Request $request, Order $order, Notifier $notifier): RedirectResponse
    {
        $this->authorizeOrder($request, $order);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:500']]);

        // Only before anyone has started working on it.
        if ($order->status !== OrderStatus::Pending) {
            return back()->withErrors(['cancel' => 'This order can no longer be cancelled because it is already '.$order->status->label().'. Please contact support.']);
        }

        $reason = ($data['reason'] ?? null) ?: 'Cancelled by customer';

        DB::transaction(function () use ($request, $order, $reason) {
            $order->update([
                'status' => OrderStatus::Cancelled,
                'cancellation_reason' => $reason,
                'cancelled_by' => $request->user()->id,
                'cancelled_at' => now(),
            ]);
            $order->delivery?->update(['delivery_status' => DeliveryStatus::Cancelled]);
            $order->statusHistory()->create([
                'status' => OrderStatus::Cancelled->value,
                'changed_by' => $request->user()->id,
                'description' => $reason,
            ]);
        });

        if ($order->merchant?->user_id) {
            $notifier->send($order->merchant->user_id, "Order {$order->order_number} cancelled",
                "The customer cancelled this order: {$reason}", NotificationType::Order);
        }

        return back()->with('status', "Order {$order->order_number} has been cancelled.");
    }

    public function review(Request $request, Order $order): RedirectResponse
    {
        $this->authorizeOrder($request, $order);
        $order->load('delivery', 'review');

        if ($order->status !== OrderStatus::Delivered) {
            return back()->withErrors(['review' => 'You can rate an order once it has been delivered.']);
        }
        if ($order->review) {
            return back()->withErrors(['review' => 'You have already rated this order.']);
        }

        $hasDriver = (bool) $order->delivery?->driver_id;
        $hasMerchant = (bool) $order->merchant_id;

        $data = $request->validate([
            'driver_rating' => [$hasDriver ? 'required' : 'prohibited', 'nullable', 'integer', 'between:1,5'],
            'merchant_rating' => [$hasMerchant ? 'required' : 'prohibited', 'nullable', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        Review::create([
            'order_id' => $order->id,
            'customer_id' => $request->user()->id,
            'driver_id' => $order->delivery?->driver_id,
            'merchant_id' => $order->merchant_id,
            'driver_rating' => $data['driver_rating'] ?? null,
            'merchant_rating' => $data['merchant_rating'] ?? null,
            'comment' => $data['comment'] ?? null,
        ]);

        return back()->with('status', 'Thank you for your feedback!');
    }

    private function authorizeOrder(Request $request, Order $order): void
    {
        abort_unless($order->customer_id === $request->user()->id, 404);
    }
}
