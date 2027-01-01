<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Delivery\DeliveryWorkflow;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Incoming orders for the signed-in merchant's shop: confirm, prepare, mark ready or decline. */
class OrderController extends Controller
{
    /** Tab => order statuses shown in it. */
    public const TABS = [
        'new' => ['pending'],
        'kitchen' => ['confirmed', 'preparing'],
        'ready' => ['ready'],
        'out' => ['assigned', 'picked_up', 'on_the_way'],
        'done' => ['delivered', 'cancelled'],
    ];

    public function index(Request $request): View
    {
        $shop = $request->user()->merchant;
        abort_unless($shop, 404);

        $tab = array_key_exists($request->query('tab'), self::TABS) ? $request->query('tab') : 'new';

        $counts = Order::where('merchant_id', $shop->id)
            ->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');

        $orders = Order::where('merchant_id', $shop->id)
            ->whereIn('status', self::TABS[$tab])
            ->with(['items', 'customer:id,full_name', 'delivery.driver:id,full_name,phone'])
            ->when($tab === 'done', fn (Builder $q) => $q->latest('updated_at'), fn (Builder $q) => $q->oldest('created_at'))
            ->paginate(20)->withQueryString();

        $tabCounts = collect(self::TABS)->map(fn ($statuses) => $statuses ? collect($statuses)->sum(fn ($s) => $counts[$s] ?? 0) : 0);

        return view('merchant.orders.index', compact('shop', 'tab', 'orders', 'tabCounts'));
    }

    public function transition(Request $request, Order $order, string $action, DeliveryWorkflow $workflow): RedirectResponse
    {
        $merchant = $request->user();

        match ($action) {
            'confirm' => $workflow->merchantConfirm($order, $merchant),
            'prepare' => $workflow->merchantPreparing($order, $merchant),
            'ready' => $workflow->merchantReady($order, $merchant),
            'reject' => $workflow->merchantReject($order, $merchant,
                $request->validate(['reason' => ['required', 'string', 'max:300']])['reason']),
        };

        return back()->with('status', match ($action) {
            'confirm' => __('Order :order confirmed.', ['order' => $order->order_number]),
            'prepare' => __('Order :order is being prepared.', ['order' => $order->order_number]),
            'ready' => __('Order :order is ready for the driver.', ['order' => $order->order_number]),
            'reject' => __('Order :order declined. The customer has been told.', ['order' => $order->order_number]),
        });
    }
}
