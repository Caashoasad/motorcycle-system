<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Delivery\LocationTracker;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class OrderController extends Controller
{
    /** Filter tab => order statuses. */
    public const FILTERS = [
        'all' => null,
        'active' => ['pending', 'confirmed', 'preparing', 'ready', 'assigned', 'picked_up', 'on_the_way'],
        'delivered' => ['delivered'],
        'cancelled' => ['cancelled'],
    ];

    public function index(Request $request): View
    {
        $filter = array_key_exists($request->query('filter'), self::FILTERS) ? $request->query('filter') : 'all';
        $q = Str::limit(trim((string) $request->query('q', '')), 60, '');
        $like = '%'.addcslashes($q, '%_\\').'%';

        // Fresh queries each time: cloning a relation shares its underlying builder.
        $counts = $request->user()->orders()->getQuery()->toBase()
            ->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');
        $filterCounts = collect(self::FILTERS)->map(fn ($statuses) => $statuses === null
            ? $counts->sum()
            : collect($statuses)->sum(fn ($s) => $counts[$s] ?? 0));

        $orders = $request->user()->orders()
            ->with(['merchant:id,shop_name,status', 'items.product'])
            ->when(self::FILTERS[$filter], fn (Builder $b, array $statuses) => $b->whereIn('status', $statuses))
            ->when($q !== '', fn (Builder $b) => $b->where(fn (Builder $w) => $w
                ->where('order_number', 'like', $like)
                ->orWhere('delivery_address', 'like', $like)
                ->orWhereHas('merchant', fn (Builder $m) => $m->where('shop_name', 'like', $like))))
            ->latest('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('customer.orders.index', compact('orders', 'filter', 'filterCounts', 'q'));
    }

    /** Polled by the order page's live map. */
    public function tracking(Request $request, Order $order, LocationTracker $tracker): JsonResponse
    {
        abort_unless($order->customer_id === $request->user()->id, 404);

        return response()->json($tracker->orderPayload($order));
    }

    public function show(Request $request, Order $order): View
    {
        // Customers only ever see their own orders (404, not 403, so ids can't be probed).
        abort_unless($order->customer_id === $request->user()->id, 404);

        $order->load(['items.product.category:id,category_name', 'items.product.stocks', 'merchant', 'delivery.driver:id,full_name,phone', 'payments', 'statusHistory', 'review']);

        return view('customer.orders.show', compact('order'));
    }
}
