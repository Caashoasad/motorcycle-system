<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderType;
use App\Http\Controllers\Controller;
use App\Models\DriverProfile;
use App\Models\Order;
use App\Services\Delivery\DeliveryWorkflow;
use App\Services\Delivery\LocationTracker;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Every order in the system, with full history. */
class OrderController extends Controller
{
    public const TABS = [
        'all' => null,
        'open' => ['pending', 'confirmed', 'preparing', 'ready', 'assigned'],
        'on_road' => ['picked_up', 'on_the_way'],
        'delivered' => ['delivered'],
        'cancelled' => ['cancelled'],
    ];

    public function index(Request $request): View
    {
        $tab = array_key_exists($request->query('tab'), self::TABS) ? $request->query('tab') : 'all';
        $type = in_array($request->query('type'), OrderType::values(), true) ? $request->query('type') : null;
        $from = $request->date('from');
        $to = $request->date('to');
        $q = Str::limit(trim((string) $request->query('q', '')), 60, '');
        $like = '%'.addcslashes($q, '%_\\').'%';

        $filtered = fn () => Order::query()
            ->when($type, fn (Builder $b) => $b->where('order_type', $type))
            ->when($from, fn (Builder $b) => $b->where('created_at', '>=', $from->startOfDay()))
            ->when($to, fn (Builder $b) => $b->where('created_at', '<=', $to->copy()->endOfDay()))
            ->when($q !== '', fn (Builder $b) => $b->where(fn (Builder $w) => $w
                ->where('order_number', 'like', $like)
                ->orWhere('delivery_address', 'like', $like)
                ->orWhere('delivery_contact_phone', 'like', $like)
                ->orWhereHas('customer', fn (Builder $c) => $c->where('full_name', 'like', $like)->orWhere('email', 'like', $like)->orWhere('phone', 'like', $like))
                ->orWhereHas('merchant', fn (Builder $m) => $m->where('shop_name', 'like', $like))));

        $counts = $filtered()->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');
        $tabCounts = collect(self::TABS)->map(fn ($s) => $s === null ? $counts->sum() : collect($s)->sum(fn ($x) => $counts[$x] ?? 0));

        $orders = $filtered()
            ->with(['customer:id,full_name', 'merchant:id,shop_name', 'delivery.driver:id,full_name'])
            ->when(self::TABS[$tab], fn (Builder $b, array $s) => $b->whereIn('status', $s))
            ->latest('created_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.orders.index', compact('orders', 'tab', 'tabCounts', 'type', 'q', 'from', 'to'));
    }

    public function show(Order $order): View
    {
        $order->load([
            'items', 'customer', 'merchant.owner:id,full_name,phone', 'payments', 'review',
            'statusHistory.changedBy:id,full_name,role',
            'delivery.driver:id,full_name,phone',
            'delivery.assignments.driver:id,full_name', 'delivery.assignments.assignedBy:id,full_name',
        ]);

        $drivers = DeliveryWorkflow::canAssign($order)
            ? DriverProfile::dispatchable()->with('user:id,full_name')
                ->whereHas('user', fn (Builder $u) => $u->where('status', 'active'))
                ->whereDoesntHave('user.deliveries', fn (Builder $d) => $d->whereIn('delivery_status', DeliveryWorkflow::ACTIVE_DELIVERY))
                ->get()->sortBy('user.full_name')->values()
            : collect();

        return view('admin.orders.show', compact('order', 'drivers'));
    }

    public function tracking(Order $order, LocationTracker $tracker): JsonResponse
    {
        return response()->json($tracker->orderPayload($order));
    }
}
