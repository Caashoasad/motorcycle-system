<?php

namespace App\Http\Controllers;

use App\Enums\OrderType;
use App\Enums\UserRole;
use App\Http\Controllers\Customer\ServiceController;
use App\Models\DeliveryFeeRule;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Throwable;

class HomeController extends Controller
{
    public function __invoke(Request $request): View
    {
        // The public page must render even if the database isn't migrated yet:
        // prices and products are then simply left out.
        $rules = collect();
        $products = collect();

        try {
            $rules = collect(OrderType::cases())
                ->mapWithKeys(fn (OrderType $type) => [$type->value => DeliveryFeeRule::currentFor($type)]);

            $products = Product::orderable()->inStock()
                ->whereNotNull('image')
                ->whereHas('merchant', fn (Builder $merchant) => $merchant->approved())
                ->with('merchant:id,shop_name')
                ->latest('id')->limit(8)->get();
        } catch (Throwable $e) {
            report($e);
        }

        $isStaff = $request->user() && $request->user()->role !== UserRole::Customer;

        $services = collect(ServiceController::SERVICES)->map(fn (array $service, string $key) => $service + [
            'rule' => $rules->get($key),
            'from' => $rules->get($key)?->feeFor(0),
            // The ordering pages are for customers; everyone else goes to their own area.
            'href' => match (true) {
                $isStaff => route('dashboard'),
                isset($service['route']) => route('customer.request.create', ['type' => $service['route']]),
                default => route('customer.services', $service['target']),
            },
        ]);

        $myOrders = $request->user() ? $this->ordersFor($request->user()) : null;

        return view('home', compact('services', 'products', 'myOrders', 'isStaff'));
    }

    /**
     * The signed-in person's own orders for the public page: a customer's orders,
     * a merchant's shop orders, a driver's jobs, or the latest orders for an admin.
     *
     * @return array{heading: string, all_url: string, active: int, items: \Illuminate\Support\Collection}
     */
    private function ordersFor(User $user): array
    {
        $active = ['pending', 'confirmed', 'preparing', 'ready', 'assigned', 'picked_up', 'on_the_way'];

        [$heading, $allUrl, $query, $link] = match ($user->role) {
            UserRole::Customer => ['Your orders', route('customer.orders.index'),
                Order::where('customer_id', $user->id),
                fn (Order $o) => route('customer.orders.show', $o)],
            UserRole::Merchant => ['Your shop\'s orders', route('merchant.orders.index'),
                Order::where('merchant_id', $user->merchant?->id ?? 0),
                fn (Order $o) => route('merchant.orders.index', ['tab' => match ($o->status->value) {
                    'pending' => 'new', 'confirmed', 'preparing' => 'kitchen', 'ready' => 'ready',
                    'delivered', 'cancelled' => 'done', default => 'out',
                }])],
            UserRole::Driver => ['Your deliveries', route('driver.deliveries.index'),
                Order::whereHas('delivery', fn ($d) => $d->where('driver_id', $user->id)),
                fn (Order $o) => route('driver.deliveries.show', $o->delivery)],
            UserRole::Admin => ['Latest orders', route('admin.orders.index'),
                Order::query(),
                fn (Order $o) => route('admin.orders.show', $o)],
        };

        $items = (clone $query)->with(['merchant:id,shop_name', 'delivery:id,order_id,driver_id'])
            ->latest('created_at')->limit(5)->get()
            ->map(fn (Order $o) => [
                'number' => $o->order_number,
                'title' => $o->merchant?->shop_name ?? $o->order_type->label(),
                'to' => $o->delivery_address,
                'status' => $o->status->label(),
                'badge' => $o->status->badge(),
                'total' => (float) $o->total_amount,
                'when' => $o->created_at,
                'url' => $link($o),
            ]);

        return [
            'heading' => $heading,
            'all_url' => $allUrl,
            'active' => (clone $query)->whereIn('status', $active)->count(),
            'items' => $items,
        ];
    }
}
