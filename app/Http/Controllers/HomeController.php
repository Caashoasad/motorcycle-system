<?php

namespace App\Http\Controllers;

use App\Enums\ApprovalStatus;
use App\Enums\OrderType;
use App\Enums\UserRole;
use App\Models\DeliveryFeeRule;
use App\Models\DriverProfile;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Throwable;

class HomeController extends Controller
{
    public function __invoke(Request $request): View
    {
        // The public page must render even if the database isn't migrated yet:
        // figures and pricing then simply show as unavailable.
        $stats = null;
        $feeRules = collect();

        try {
            $stats = [
                'merchants' => Merchant::approved()->count(),
                'drivers' => DriverProfile::where('verification_status', ApprovalStatus::Approved->value)->count(),
                'customers' => User::role(UserRole::Customer)->count(),
                'orders' => Order::count(),
            ];

            $feeRules = collect(OrderType::cases())
                ->map(fn (OrderType $type) => ['type' => $type, 'rule' => DeliveryFeeRule::currentFor($type)]);
        } catch (Throwable $e) {
            report($e);
            $stats = null;
            $feeRules = collect();
        }

        $myOrders = $request->user() ? $this->ordersFor($request->user()) : null;

        return view('home', compact('stats', 'feeRules', 'myOrders'));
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
