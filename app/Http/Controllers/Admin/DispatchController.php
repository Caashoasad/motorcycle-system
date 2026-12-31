<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Delivery;
use App\Models\DriverProfile;
use App\Models\Order;
use App\Models\User;
use App\Services\AdminActivityLogger;
use App\Services\Delivery\DeliveryWorkflow;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Dispatch board: give open orders to available drivers and watch jobs in progress. */
class DispatchController extends Controller
{
    public function index(): View
    {
        $with = ['merchant:id,shop_name', 'customer:id,full_name', 'delivery.driver:id,full_name,phone'];

        // Orders a driver can be given now: parcel/pickup requests straight away,
        // shop orders once the shop has confirmed them.
        $needsDriver = Order::with($with)
            ->whereHas('delivery', fn (Builder $d) => $d->where('delivery_status', 'pending'))
            ->where(fn (Builder $q) => $q
                ->where(fn (Builder $p) => $p->whereNull('merchant_id')->where('status', 'pending'))
                ->orWhere(fn (Builder $m) => $m->whereNotNull('merchant_id')->whereIn('status', ['confirmed', 'preparing', 'ready'])))
            ->oldest('created_at')->get();

        $awaitingShop = Order::with($with)->whereNotNull('merchant_id')->where('status', 'pending')->oldest('created_at')->get();

        $awaitingDriver = Order::with($with)
            ->whereHas('delivery', fn (Builder $d) => $d->where('delivery_status', 'assigned'))
            ->whereNotIn('status', ['delivered', 'cancelled'])
            ->oldest('created_at')->get();

        $inProgress = Order::with($with)
            ->whereHas('delivery', fn (Builder $d) => $d->whereIn('delivery_status', ['accepted', 'picked_up', 'on_the_way']))
            ->oldest('created_at')->get();

        $deliveredToday = Delivery::where('delivery_status', 'delivered')->where('delivered_at', '>=', today())->count();

        $drivers = DriverProfile::dispatchable()
            ->with('user:id,full_name,phone,status')
            ->whereHas('user', fn (Builder $u) => $u->where('status', 'active'))
            ->whereDoesntHave('user.deliveries', fn (Builder $d) => $d->whereIn('delivery_status', DeliveryWorkflow::ACTIVE_DELIVERY))
            ->get()->sortBy('user.full_name')->values();

        $driverCounts = DriverProfile::where('verification_status', 'approved')
            ->selectRaw('availability, count(*) as c')->groupBy('availability')->pluck('c', 'availability');

        return view('admin.dispatch.index', compact(
            'needsDriver', 'awaitingShop', 'awaitingDriver', 'inProgress', 'deliveredToday', 'drivers', 'driverCounts',
        ));
    }

    public function assign(Request $request, Order $order, DeliveryWorkflow $workflow, AdminActivityLogger $logger): RedirectResponse
    {
        $data = $request->validate([
            'driver_id' => ['required', 'integer', Rule::exists('users', 'id')->where('role', UserRole::Driver->value)],
        ], ['driver_id.required' => __('Choose a driver first.')]);

        $order->load('delivery');
        abort_unless($order->delivery, 404);

        $driver = User::with('driverProfile')->findOrFail($data['driver_id']);
        $order->refresh();
        if (
            $order->delivery_district
            && $driver->driverProfile?->district
            && $driver->driverProfile->district !== $order->delivery_district
        ) {
            return back()->withErrors([
                'driver_id' => __('This driver does not work in the order delivery area.'),
            ]);
        }
        $workflow->assign($order, $driver, $request->user());

        $logger->log($request->user(), 'dispatch.assign', "Assigned {$driver->full_name} to order {$order->order_number}");

        return back()->with('status', __(':driver assigned to :order. Waiting for them to accept.', ['driver' => $driver->full_name, 'order' => $order->order_number]));
    }
}
