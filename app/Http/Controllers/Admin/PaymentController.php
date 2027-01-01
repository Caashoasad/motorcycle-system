<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\AdminActivityLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(array_column(PaymentStatus::cases(), 'value'))],
            'method' => ['nullable', Rule::in(['cash', 'evc_plus', 'edahab', 'golis', 'other'])],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', Rule::when($request->filled('from'), ['after_or_equal:from'])],
            'q' => ['nullable', 'string', 'max:80'],
        ]);
        $from = isset($filters['from']) ? now()->parse($filters['from'])->startOfDay() : null;
        $to = isset($filters['to']) ? now()->parse($filters['to'])->endOfDay() : null;

        $period = Payment::query()
            ->when($from, fn ($query) => $query->where('created_at', '>=', $from))
            ->when($to, fn ($query) => $query->where('created_at', '<=', $to));
        $statusTotals = (clone $period)
            ->selectRaw('payment_status, COUNT(*) as count, SUM(amount) as amount')
            ->groupBy('payment_status')
            ->get()
            ->keyBy('payment_status');

        $q = trim($filters['q'] ?? '');
        $like = '%'.addcslashes($q, '%_\\').'%';
        $payments = (clone $period)
            ->with(['order.customer:id,full_name,phone', 'order.merchant:id,shop_name'])
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('payment_status', $status))
            ->when($filters['method'] ?? null, fn ($query, $method) => $query->where('payment_method', $method))
            ->when($q !== '', fn ($query) => $query->whereHas('order', fn ($order) => $order
                ->where('order_number', 'like', $like)
                ->orWhereHas('customer', fn ($customer) => $customer->where('full_name', 'like', $like)
                    ->orWhere('phone', 'like', $like))))
            ->latest('created_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.payments.index', [
            'payments' => $payments,
            'filters' => $filters,
            'statusTotals' => $statusTotals,
        ]);
    }

    public function update(Request $request, Payment $payment, AdminActivityLogger $logger): RedirectResponse
    {
        $data = $request->validate([
            'payment_status' => ['required', Rule::in(array_column(PaymentStatus::cases(), 'value'))],
            'transaction_reference' => ['nullable', 'string', 'max:150', Rule::unique('payments', 'transaction_reference')->ignore($payment->id)],
        ]);

        DB::transaction(function () use ($payment, $data, $request, $logger): void {
            $lockedPayment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            $next = PaymentStatus::from($data['payment_status']);
            $allowed = match ($lockedPayment->payment_status) {
                PaymentStatus::Pending => [PaymentStatus::Paid, PaymentStatus::Failed],
                PaymentStatus::Paid => [PaymentStatus::Refunded],
                default => [],
            };

            if (! in_array($next, $allowed, true)) {
                abort(422, __('This payment can no longer be changed to that status.'));
            }

            $lockedPayment->update([
                'payment_status' => $next,
                'paid_at' => $next === PaymentStatus::Paid ? now() : $lockedPayment->paid_at,
                'transaction_reference' => $data['transaction_reference'] ?? $lockedPayment->transaction_reference,
            ]);

            $logger->log(
                $request->user(),
                'payment.status_updated',
                "Payment #{$lockedPayment->id} changed to {$next->value}",
            );
        });

        return back()->with('status', __('Payment status updated.'));
    }
}
