@extends('layouts.dashboard')

@section('title', 'Payments')

@php
    $currency = config('mdms.currency.symbol');
    $statuses = \App\Enums\PaymentStatus::cases();
    $methods = \App\Enums\PaymentMethod::cases();
@endphp

@section('content')
    <div class="mb-4">
        <div class="page-eyebrow">Finance</div>
        <h1 class="page-title">Payments</h1>
        <p class="page-sub">Review payment records and reconcile cash or mobile-money payments. No provider is charged automatically.</p>
    </div>

    <div class="row g-3 mb-3">
        @foreach ($statuses as $status)
            @php($total = $statusTotals[$status->value] ?? null)
            <div class="col-6 col-xl-3">
                <div class="d-card kpi">
                    <div class="kpi-top">
                        <span class="kpi-name">{{ $status->label() }}</span>
                        <span class="kpi-ico"><i class="bi bi-credit-card"></i></span>
                    </div>
                    <div class="kpi-num">{{ number_format((int) ($total->count ?? 0)) }}</div>
                    <div class="kpi-note">{{ $currency }}{{ number_format((float) ($total->amount ?? 0), 2) }} recorded</div>
                </div>
            </div>
        @endforeach
    </div>

    <form method="GET" action="{{ route('admin.payments.index') }}" class="d-card p-3 mb-3" role="search">
        <div class="row g-2 align-items-end">
            <div class="col-lg-4">
                <label for="q" class="form-label small fw-medium mb-1">Search</label>
                <input id="q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="Order number, customer or phone">
            </div>
            <div class="col-sm-6 col-lg-2">
                <label for="status" class="form-label small fw-medium mb-1">Status</label>
                <select id="status" name="status" class="form-select">
                    <option value="">All statuses</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-6 col-lg-2">
                <label for="method" class="form-label small fw-medium mb-1">Method</label>
                <select id="method" name="method" class="form-select">
                    <option value="">All methods</option>
                    @foreach ($methods as $method)
                        <option value="{{ $method->value }}" @selected(($filters['method'] ?? '') === $method->value)>{{ $method->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-6 col-lg-1">
                <label for="from" class="form-label small fw-medium mb-1">From</label>
                <input id="from" type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="form-control">
            </div>
            <div class="col-sm-6 col-lg-1">
                <label for="to" class="form-label small fw-medium mb-1">To</label>
                <input id="to" type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="form-control">
            </div>
            <div class="col-lg-2">
                <button class="btn btn-navy w-100" type="submit"><i class="bi bi-funnel me-1"></i> Filter</button>
            </div>
        </div>
    </form>

    <div class="d-card">
        @if ($payments->isEmpty())
            <div class="empty-state"><i class="bi bi-credit-card"></i>No payments match these filters.</div>
        @else
            <div class="table-responsive">
                <table class="table d-table align-middle">
                    <thead>
                    <tr><th>Order</th><th>Customer / merchant</th><th>Method</th><th>Reference</th><th class="num">Amount</th><th>Status</th><th>Updated</th><th>Action</th></tr>
                    </thead>
                    <tbody>
                    @foreach ($payments as $payment)
                        <tr>
                            <td>
                                <a class="fw-semibold" href="{{ route('admin.orders.show', $payment->order) }}">{{ $payment->order->order_number }}</a>
                                <div class="small text-body-secondary">#{{ $payment->id }}</div>
                            </td>
                            <td>
                                <div>{{ $payment->order->customer?->full_name ?? '—' }}</div>
                                <div class="small text-body-secondary">{{ $payment->order->merchant?->shop_name ?? $payment->order->order_type->label() }}</div>
                            </td>
                            <td>{{ $payment->payment_method->label() }}</td>
                            <td class="small">{{ $payment->transaction_reference ?: '—' }}</td>
                            <td class="num fw-semibold">{{ $currency }}{{ number_format((float) $payment->amount, 2) }}</td>
                            <td><span class="st-badge bg-{{ $payment->payment_status->badge() }}-subtle text-{{ $payment->payment_status->badge() }}">{{ $payment->payment_status->label() }}</span></td>
                            <td class="small text-nowrap">{{ $payment->updated_at?->format('j M Y, H:i') }}</td>
                            <td>
                                @if ($payment->payment_status === \App\Enums\PaymentStatus::Pending || $payment->payment_status === \App\Enums\PaymentStatus::Paid)
                                    <form method="POST" action="{{ route('admin.payments.update', $payment) }}" class="d-flex gap-1">
                                        @csrf @method('PATCH')
                                        <select name="payment_status" class="form-select form-select-sm" aria-label="New status for payment {{ $payment->id }}">
                                            @if ($payment->payment_status === \App\Enums\PaymentStatus::Pending)
                                                <option value="paid">Mark paid</option>
                                                <option value="failed">Mark failed</option>
                                            @else
                                                <option value="refunded">Mark refunded</option>
                                            @endif
                                        </select>
                                        <input name="transaction_reference" class="form-control form-control-sm" maxlength="150" placeholder="Reference (optional)" aria-label="Transaction reference">
                                        <button class="btn btn-sm btn-navy text-nowrap" type="submit">Save</button>
                                    </form>
                                @else
                                    <span class="small text-body-secondary">Final</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="px-3 pb-3">{{ $payments->links() }}</div>
        @endif
    </div>
@endsection
