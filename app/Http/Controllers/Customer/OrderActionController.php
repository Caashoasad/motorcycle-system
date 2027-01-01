<?php

namespace App\Http\Controllers\Customer;

use App\Enums\DeliveryStatus;
use App\Enums\NotificationType;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Services\Notifier;
use App\Services\Ordering\Cart;
use App\Services\Ordering\StockKeeper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Things a customer can do to their own order: cancel it (while pending, for a few minutes) and review it (once delivered). */
class OrderActionController extends Controller
{
    public function cancel(Request $request, Order $order, Notifier $notifier, StockKeeper $stock): RedirectResponse
    {
        $this->authorizeOrder($request, $order);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:500']]);

        // Only before anyone has started working on it.
        if ($order->status !== OrderStatus::Pending) {
            return back()->withErrors(['cancel' => __('This order can no longer be cancelled. Its status is now “:status”. Please contact support.', ['status' => $order->status->label()])]);
        }

        if ($order->cancelSecondsLeft() === 0) {
            return back()->withErrors(['cancel' => __('The time to cancel this order has passed. Please contact support.')]);
        }

        $reason = ($data['reason'] ?? null) ?: 'Cancelled by customer';

        DB::transaction(function () use ($request, $order, $reason, $stock) {
            // The shop may have accepted it, or a second click cancelled it, a moment ago.
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($order->status !== OrderStatus::Pending) {
                throw ValidationException::withMessages(['cancel' => __('This order can no longer be cancelled. Its status is now “:status”. Please contact support.', ['status' => $order->status->label()])]);
            }

            $order->update([
                'status' => OrderStatus::Cancelled,
                'cancellation_reason' => $reason,
                'cancelled_by' => $request->user()->id,
                'cancelled_at' => now(),
            ]);
            $order->delivery?->update(['delivery_status' => DeliveryStatus::Cancelled]);
            $stock->giveBack($order);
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

        return back()->with('status', __('Order :order has been cancelled.', ['order' => $order->order_number]));
    }

    /** Puts everything from an old order that is still for sale into the cart, at today's prices. */
    public function reorder(Request $request, Order $order, Cart $cart): RedirectResponse
    {
        $this->authorizeOrder($request, $order);

        $items = $order->items()->get();
        $products = Product::orderable()->whereKey($items->pluck('product_id'))
            ->whereHas('merchant', fn ($m) => $m->approved())->with('stocks')->get()->keyBy('id');
        $forSale = $items->filter(fn (OrderItem $item) => $products->get($item->product_id)?->offers($item->size, $item->color)
            && $products[$item->product_id]->stockFor($item->size, $item->color) !== 0);

        if ($forSale->isEmpty()) {
            return back()->withErrors(['reorder' => __('Nothing from this order is for sale right now.')]);
        }

        foreach ($forSale as $item) {
            $cart->add($products[$item->product_id], $item->quantity, $item->size, $item->color);
        }

        return redirect()->route('customer.checkout')->with('status', $forSale->count() < $items->count()
            ? __('Some items are no longer for sale. The rest are in your cart.')
            : __('The items are in your cart. Check today\'s prices before you pay.'));
    }

    public function review(Request $request, Order $order): RedirectResponse
    {
        $this->authorizeOrder($request, $order);
        $order->load('delivery', 'review');

        if ($order->status !== OrderStatus::Delivered) {
            return back()->withErrors(['review' => __('You can rate an order once it has been delivered.')]);
        }
        if ($order->review) {
            return back()->withErrors(['review' => __('You have already rated this order.')]);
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

        return back()->with('status', __('Thank you for your feedback!'));
    }

    private function authorizeOrder(Request $request, Order $order): void
    {
        abort_unless($order->customer_id === $request->user()->id, 404);
    }
}
