<?php

namespace App\Http\Controllers;

use App\Enums\OrderType;
use App\Http\Controllers\Customer\ServiceController;
use App\Models\Delivery;
use App\Models\DeliveryFeeRule;
use App\Models\Merchant;
use App\Services\AdminDashboardStats;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * /dashboard sends each user to their own role area. The role pages show the
 * account's real state; their full feature sets arrive in Phases 3–8.
 */
class DashboardController extends Controller
{
    public function redirect(Request $request): RedirectResponse
    {
        // Keep flash messages (e.g. "Welcome back") across this extra hop.
        $request->session()->reflash();

        return redirect()->route($request->user()->role->value.'.dashboard');
    }

    public function admin(Request $request, AdminDashboardStats $stats): View
    {
        return view('dashboard.admin', [
            'user' => $request->user(),
            'kpis' => $stats->kpis(),
            'revenue' => $stats->monthlyRevenue(),
            'recentOrders' => $stats->recentOrders(),
            'pending' => $stats->pendingRegistrations(),
        ]);
    }

    public function customer(Request $request): View
    {
        $user = $request->user()->loadCount(['orders', 'addresses']);

        $orders = $user->orders()->with('merchant:id,shop_name')->latest('created_at');

        $services = collect(ServiceController::SERVICES)->map(function (array $s, string $key) {
            $rule = DeliveryFeeRule::currentFor(OrderType::from($key));
            $href = isset($s['route'])
                ? route('customer.request.create', ['type' => $s['route']])
                : route('customer.services', $s['target']);

            return $s + ['key' => $key, 'href' => $href, 'from' => $rule?->feeFor(0)];
        });

        return view('dashboard.customer', [
            'user' => $user,
            'services' => $services,
            'merchants' => Merchant::approved()
                ->withCount(['products' => fn ($p) => $p->orderable()])
                ->with('coverProduct')
                ->orderByDesc('products_count')->orderBy('shop_name')
                ->limit(6)->get(),
            'activeOrders' => (clone $orders)->whereNotIn('status', ['delivered', 'cancelled'])->limit(3)->get(),
            'recentOrders' => (clone $orders)->limit(5)->get(),
            'deliveredCount' => $user->orders()->where('status', 'delivered')->count(),
            'totalSpent' => (float) $user->orders()->where('status', 'delivered')->sum('total_amount'),
            'defaultAddress' => $user->addresses()->where('is_default', true)->first(),
        ]);
    }

    public function driver(Request $request): View
    {
        $user = $request->user()->load('driverProfile');
        $jobs = Delivery::where('driver_id', $user->id)
            ->with(['order', 'order.merchant:id,shop_name,address']);

        $today = (clone $jobs)->where('delivery_status', 'delivered')->where('delivered_at', '>=', today())->get();

        return view('dashboard.driver', [
            'user' => $user,
            'newJobs' => (clone $jobs)->where('delivery_status', 'assigned')->oldest('assigned_at')->get(),
            'currentJobs' => (clone $jobs)->whereIn('delivery_status', ['accepted', 'picked_up', 'on_the_way'])->oldest('accepted_at')->get(),
            'recent' => (clone $jobs)->whereIn('delivery_status', ['delivered', 'failed', 'cancelled'])->latest('updated_at')->limit(5)->get(),
            'todayCount' => $today->count(),
            'todayKm' => (float) $today->sum('distance_km'),
            'todayFees' => (float) $today->sum(fn (Delivery $d) => (float) $d->order->delivery_fee),
            'totalDelivered' => (clone $jobs)->where('delivery_status', 'delivered')->count(),
        ]);
    }

    public function merchant(Request $request): View
    {
        $user = $request->user()->load('merchant');
        $shop = $user->merchant;

        if (! $shop) {
            return view('dashboard.merchant', compact('user', 'shop'));
        }

        return view('dashboard.merchant', [
            'user' => $user,
            'shop' => $shop,
            'newOrders' => $shop->orders()->where('status', 'pending')->count(),
            'inKitchen' => $shop->orders()->whereIn('status', ['confirmed', 'preparing'])->count(),
            'ordersToday' => $shop->orders()->where('created_at', '>=', today())->count(),
            'monthSales' => (float) $shop->orders()->where('status', 'delivered')
                ->where('delivered_at', '>=', now()->startOfMonth())->sum('subtotal'),
            'rating' => $shop->reviews()->avg('merchant_rating'),
            'productCount' => $shop->products()->count(),
            'recentOrders' => $shop->orders()->with('customer:id,full_name')->latest('created_at')->latest('id')->limit(6)->get(),
        ]);
    }
}
