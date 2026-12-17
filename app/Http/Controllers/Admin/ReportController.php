<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderType;
use App\Enums\PaymentStatus;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', Rule::when($request->filled('from'), ['after_or_equal:from'])],
        ]);
        $from = isset($filters['from'])
            ? now()->parse($filters['from'])->startOfDay()
            : now()->startOfMonth();
        $to = isset($filters['to'])
            ? now()->parse($filters['to'])->endOfDay()
            : now()->endOfDay();

        if ($from->greaterThan($to)) {
            throw ValidationException::withMessages(['from' => 'The start date must be before the end date.']);
        }

        $orders = Order::query()->whereBetween('created_at', [$from, $to]);
        $payments = Payment::query()->whereBetween('created_at', [$from, $to]);
        $orderTotals = (clone $orders)
            ->selectRaw('COUNT(*) as count, COALESCE(SUM(total_amount), 0) as gross, COALESCE(SUM(delivery_fee), 0) as fees, COALESCE(SUM(platform_fee), 0) as platform_fees, COALESCE(SUM(merchant_commission), 0) as merchant_commissions')
            ->first();

        $statusRows = (clone $orders)
            ->selectRaw('status, COUNT(*) as count, COALESCE(SUM(total_amount), 0) as total')
            ->groupBy('status')
            ->get()
            ->keyBy('status');
        $serviceRows = (clone $orders)
            ->selectRaw('order_type, COUNT(*) as count, COALESCE(SUM(total_amount), 0) as total')
            ->groupBy('order_type')
            ->get()
            ->keyBy('order_type');
        $paymentRows = (clone $payments)
            ->selectRaw('payment_status, COUNT(*) as count, COALESCE(SUM(amount), 0) as total')
            ->groupBy('payment_status')
            ->get()
            ->keyBy('payment_status');

        $paidRevenue = (clone $payments)
            ->where('payment_status', PaymentStatus::Paid->value)
            ->sum('amount');

        $topMerchants = Merchant::query()
            ->whereHas('orders', fn ($query) => $query->whereBetween('created_at', [$from, $to]))
            ->withCount(['orders' => fn (Builder $query) => $query->whereBetween('created_at', [$from, $to])])
            ->withSum(['orders' => fn (Builder $query) => $query->whereBetween('created_at', [$from, $to])], 'total_amount')
            ->orderByDesc('orders_count')
            ->limit(5)
            ->get();

        return view('admin.reports.index', [
            'from' => $from,
            'to' => $to,
            'orderTotals' => $orderTotals,
            'statusRows' => $statusRows,
            'serviceRows' => $serviceRows,
            'paymentRows' => $paymentRows,
            'paidRevenue' => (float) $paidRevenue,
            'topMerchants' => $topMerchants,
            'orderStatuses' => OrderStatus::cases(),
            'orderTypes' => OrderType::cases(),
            'paymentStatuses' => PaymentStatus::cases(),
        ]);
    }
}
