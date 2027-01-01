<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderType;
use App\Enums\PaymentStatus;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\Payment;
use App\Services\AdminActivityLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        [$from, $to] = $this->period($request);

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

    /** Orders in the selected period as a spreadsheet-ready CSV. */
    public function export(Request $request, AdminActivityLogger $log): StreamedResponse
    {
        [$from, $to] = $this->period($request);
        $log->log($request->user(), 'report.export', "Exported orders {$from->toDateString()} to {$to->toDateString()}");

        return response()->streamDownload(function () use ($from, $to) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\u{FEFF}"); // Lets Excel read names as UTF-8.
            $this->writeRow($out, [__('Order'), __('Placed'), __('Service'), __('Status'), __('Customer'), __('Merchant'), __('Driver'),
                __('Subtotal'), __('Delivery fee'), __('Total'), __('Platform fee'), __('Merchant commission'), __('Payment method'), __('Payment status')]);

            Order::with(['customer:id,full_name', 'merchant:id,shop_name', 'delivery.driver:id,full_name', 'payments'])
                ->whereBetween('created_at', [$from, $to])
                ->lazyById(500)
                ->each(function (Order $order) use ($out) {
                    $payment = $order->payments->last();
                    $this->writeRow($out, [
                        $order->order_number, $order->created_at->format('Y-m-d H:i'), $order->order_type->label(), $order->status->label(),
                        $order->customer?->full_name, $order->merchant?->shop_name, $order->delivery?->driver?->full_name,
                        $order->subtotal, $order->delivery_fee, $order->total_amount, $order->platform_fee, $order->merchant_commission,
                        $payment?->payment_method->label(), $payment?->payment_status->label(),
                    ]);
                });

            fclose($out);
        }, "orders-{$from->toDateString()}-to-{$to->toDateString()}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Names are typed by users, so a leading = + - @ is quoted: a spreadsheet would run it as a formula.
     *
     * @param  resource  $out
     * @param  list<mixed>  $cells
     */
    private function writeRow($out, array $cells): void
    {
        fputcsv($out, array_map(
            fn ($cell) => is_string($cell) && ! is_numeric($cell) && preg_match('/^[=+\-@\t\r]/', $cell) ? "'".$cell : $cell,
            $cells,
        ), escape: '');
    }

    /** @return array{0: Carbon, 1: Carbon} Start and end of the selected period; defaults to this month so far. */
    private function period(Request $request): array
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
            throw ValidationException::withMessages(['from' => __('The start date must be before the end date.')]);
        }

        return [$from, $to];
    }
}
