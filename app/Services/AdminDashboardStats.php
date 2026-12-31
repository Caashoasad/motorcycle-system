<?php

namespace App\Services;

use App\Enums\ApprovalStatus;
use App\Enums\DeliveryStatus;
use App\Enums\DriverAvailability;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Delivery;
use App\Models\DriverProfile;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Every figure on the admin dashboard, computed from live tables.
 * Trends compare like-for-like periods (today vs yesterday, month-to-date vs the
 * same days last month) so a partial month never looks like a collapse.
 */
class AdminDashboardStats
{
    private CarbonImmutable $now;

    public function __construct()
    {
        $this->now = CarbonImmutable::now();
    }

    public function kpis(): array
    {
        $drivers = DriverProfile::query()
            ->selectRaw('verification_status, availability, COUNT(*) as total')
            ->groupBy('verification_status', 'availability')
            ->get();

        $approved = $drivers->where('verification_status', ApprovalStatus::Approved);
        $approvedDrivers = (int) $approved->sum('total');
        $pendingDrivers = (int) $drivers->where('verification_status', ApprovalStatus::Pending)->sum('total');
        $available = (int) $approved->where('availability', DriverAvailability::Available)->sum('total');
        $busy = (int) $approved->where('availability', DriverAvailability::Busy)->sum('total');

        $activeDeliveries = Delivery::whereIn('delivery_status', [
            DeliveryStatus::Accepted->value, DeliveryStatus::PickedUp->value, DeliveryStatus::OnTheWay->value,
        ])->count();

        $merchantCounts = Merchant::selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        $today = $this->now->startOfDay();
        $ordersToday = Order::where('created_at', '>=', $today)->count();
        $ordersYesterday = Order::whereBetween('created_at', [$today->subDay(), $today->subSecond()])->count();
        $deliveredToday = Order::where('created_at', '>=', $today)->where('status', OrderStatus::Delivered->value)->count();

        $monthStart = $this->now->startOfMonth();
        $lastMonthStart = $monthStart->subMonthNoOverflow();
        $lastMonthSameDay = $lastMonthStart->addSeconds($this->now->diffInSeconds($monthStart, true));

        $revenueMtd = $this->paidRevenue($monthStart, $this->now);
        $revenueLastMtd = $this->paidRevenue($lastMonthStart, $lastMonthSameDay);
        $systemRevenueMtd = $this->systemRevenue($monthStart, $this->now);
        $systemRevenueLastMtd = $this->systemRevenue($lastMonthStart, $lastMonthSameDay);

        $customers = User::role(UserRole::Customer)->count();
        $newCustomers = User::role(UserRole::Customer)->where('created_at', '>=', $monthStart)->count();
        $newCustomersLast = User::role(UserRole::Customer)
            ->whereBetween('created_at', [$lastMonthStart, $lastMonthSameDay])->count();

        return [
            'drivers' => [
                ['label' => __('Verified drivers'), 'icon' => 'bi-person-badge', 'value' => $approvedDrivers,
                    'note' => $pendingDrivers ? __(':count awaiting verification', ['count' => $pendingDrivers]) : __('All registrations reviewed')],
                ['label' => __('Online now'), 'icon' => 'bi-broadcast', 'value' => $available + $busy,
                    'note' => __('of :count verified drivers', ['count' => $approvedDrivers])],
                ['label' => __('On a delivery'), 'icon' => 'bi-scooter', 'value' => $activeDeliveries,
                    'note' => __('Accepted, picked up or on the way')],
                ['label' => __('Available'), 'icon' => 'bi-check2-circle', 'value' => $available,
                    'note' => __('Ready for dispatch')],
            ],
            'business' => [
                ['label' => __('Approved merchants'), 'icon' => 'bi-shop', 'value' => (int) ($merchantCounts[ApprovalStatus::Approved->value] ?? 0),
                    'note' => ($p = (int) ($merchantCounts[ApprovalStatus::Pending->value] ?? 0)) ? __(':count awaiting approval', ['count' => $p]) : __('All applications reviewed')],
                ['label' => __("Today's orders"), 'icon' => 'bi-receipt', 'value' => $ordersToday,
                    'trend' => $this->trend($ordersToday, $ordersYesterday), 'trendLabel' => __('vs yesterday'),
                    'note' => __(':count delivered', ['count' => $deliveredToday])],
                ['label' => __('Revenue this month'), 'icon' => 'bi-cash-stack', 'value' => $revenueMtd, 'money' => true,
                    'trend' => $this->trend($revenueMtd, $revenueLastMtd), 'trendLabel' => __('vs last month'),
                    'note' => __('Paid payments, month to date')],
                ['label' => __('System revenue'), 'icon' => 'bi-pie-chart', 'value' => $systemRevenueMtd, 'money' => true,
                    'trend' => $this->trend($systemRevenueMtd, $systemRevenueLastMtd), 'trendLabel' => __('vs last month'),
                    'note' => __('Delivery fees + merchant commissions')],
                ['label' => __('Customers'), 'icon' => 'bi-people', 'value' => $customers,
                    'trend' => $this->trend($newCustomers, $newCustomersLast), 'trendLabel' => __('new vs last month'),
                    'note' => __(':count joined this month', ['count' => $newCustomers])],
            ],
            'pendingDrivers' => $pendingDrivers,
            'pendingMerchants' => (int) ($merchantCounts[ApprovalStatus::Pending->value] ?? 0),
            'driverStatus' => [
                'total' => $approvedDrivers,
                'rows' => [
                    ['label' => __('Available'), 'icon' => DriverAvailability::Available->icon(), 'value' => $available, 'tone' => 'good'],
                    ['label' => __('Busy'), 'icon' => DriverAvailability::Busy->icon(), 'value' => $busy, 'tone' => 'warning'],
                    ['label' => __('Offline'), 'icon' => DriverAvailability::Offline->icon(), 'value' => max(0, $approvedDrivers - $available - $busy), 'tone' => 'neutral'],
                ],
            ],
        ];
    }

    /**
     * Last 12 calendar months (oldest first): paid revenue and delivery fees of delivered orders.
     *
     * @return array{labels: list<string>, months: list<string>, revenue: list<float>, fees: list<float>}
     */
    public function monthlyRevenue(): array
    {
        $start = $this->now->startOfMonth()->subMonths(11);

        $revenue = Payment::query()
            ->where('payment_status', PaymentStatus::Paid->value)
            ->where('paid_at', '>=', $start)
            ->selectRaw($this->monthExpr('paid_at').' as ym, SUM(amount) as total')
            ->groupBy('ym')
            ->pluck('total', 'ym');

        $fees = Order::query()
            ->where('status', OrderStatus::Delivered->value)
            ->where('delivered_at', '>=', $start)
            ->selectRaw($this->monthExpr('delivered_at').' as ym, SUM(delivery_fee) as total')
            ->groupBy('ym')
            ->pluck('total', 'ym');

        $out = ['labels' => [], 'months' => [], 'revenue' => [], 'fees' => []];
        for ($i = 0; $i < 12; $i++) {
            $month = $start->addMonths($i);
            $key = $month->format('Y-m');
            $out['labels'][] = $month->translatedFormat('M');
            $out['months'][] = $month->translatedFormat('F Y');
            $out['revenue'][] = round((float) ($revenue[$key] ?? 0), 2);
            $out['fees'][] = round((float) ($fees[$key] ?? 0), 2);
        }

        return $out;
    }

    /** @return Collection<int, Order> */
    public function recentOrders(int $limit = 6): Collection
    {
        return Order::with(['customer:id,full_name', 'merchant:id,shop_name'])
            ->latest('created_at')
            ->limit($limit)
            ->get();
    }

    /** Latest pending driver and merchant registrations, newest first. */
    public function pendingRegistrations(int $limit = 5): Collection
    {
        $drivers = DriverProfile::with('user:id,full_name,phone')
            ->where('verification_status', ApprovalStatus::Pending->value)
            ->latest('created_at')->limit($limit)->get()
            ->map(fn (DriverProfile $d) => [
                'type' => __('Driver'), 'icon' => 'bi-person-badge',
                'name' => $d->user?->full_name, 'detail' => $d->motorcycle_plate, 'at' => $d->created_at,
            ]);

        $merchants = Merchant::with('owner:id,full_name')
            ->where('status', ApprovalStatus::Pending->value)
            ->latest('created_at')->limit($limit)->get()
            ->map(fn (Merchant $m) => [
                'type' => $m->shop_type->label(), 'icon' => $m->shop_type->icon(),
                'name' => $m->shop_name, 'detail' => $m->owner?->full_name, 'at' => $m->created_at,
            ]);

        return $drivers->concat($merchants)->sortByDesc('at')->take($limit)->values();
    }

    /** @return array{direction: string, percent: ?float}|null  null = no basis for comparison */
    private function trend(float|int $current, float|int $previous): ?array
    {
        if ($previous == 0) {
            return $current == 0 ? null : ['direction' => 'up', 'percent' => null];
        }

        $change = ($current - $previous) / $previous * 100;

        return [
            'direction' => $change > 0 ? 'up' : ($change < 0 ? 'down' : 'flat'),
            'percent' => round(abs($change), 1),
        ];
    }

    private function paidRevenue(CarbonImmutable $from, CarbonImmutable $to): float
    {
        return round((float) Payment::query()
            ->where('payment_status', PaymentStatus::Paid->value)
            ->whereBetween('paid_at', [$from, $to])
            ->sum('amount'), 2);
    }

    private function systemRevenue(CarbonImmutable $from, CarbonImmutable $to): float
    {
        $commissions = Order::query()
            ->whereBetween('created_at', [$from, $to])
            ->selectRaw('COALESCE(SUM(platform_fee), 0) + COALESCE(SUM(merchant_commission), 0) as total')
            ->value('total');

        return round((float) $commissions, 2);
    }

    /** "YYYY-MM" for a datetime column on MySQL/MariaDB and SQLite (tests). */
    private function monthExpr(string $column): string
    {
        return DB::getDriverName() === 'sqlite'
            ? "strftime('%Y-%m', {$column})"
            : "DATE_FORMAT({$column}, '%Y-%m')";
    }
}
