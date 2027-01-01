@extends('layouts.dashboard')

@section('title', __('Payments'))

@php
    $currency = config('mdms.currency.symbol');
    $statuses = \App\Enums\PaymentStatus::cases();
    $methods = \App\Enums\PaymentMethod::cases();
@endphp

@section('content')
    <div class="mb-4">
        <h1 class="page-title"><i class="bi bi-credit-card page-ico" aria-hidden="true"></i>{{ __('Payments') }}</h1>
        <p class="page-sub">{{ __('Review payment records and reconcile cash or mobile-money payments. No provider is charged automatically.') }}</p>
    </div>

    <div class="row g-3 mb-3">
        @foreach ($statuses as $status)
            @php($total = $statusTotals[$status->value] ?? null)
            <div class="col-6 col-xl-3">
                <div class="d-card kpi">
                    <div class="kpi-top">
                        <span class="kpi-name">{{ $status->label() }}</span>
                        <span class="kpi-ico"><i class="bi {{ $status->icon() }}"></i></span>
                    </div>
                    <div class="kpi-num">{{ number_format((int) ($total->count ?? 0)) }}</div>
                    <div class="kpi-note">{{ __(':amount recorded', ['amount' => $currency.number_format((float) ($total->amount ?? 0), 2)]) }}</div>
                </div>
            </div>
        @endforeach
    </div>

    <form method="GET" action="{{ route('admin.payments.index') }}" class="d-card p-3 mb-3" role="search">
        <div class="row g-2 align-items-end">
            <div class="col-lg-3">
                <label for="q" class="form-label small fw-medium mb-1"><i class="bi bi-search" aria-hidden="true"></i>{{ __('Search') }}</label>
                <input id="q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="{{ __('Order number, customer or phone') }}">
            </div>
            <div class="col-sm-6 col-lg-2">
                <label for="status" class="form-label small fw-medium mb-1"><i class="bi bi-activity" aria-hidden="true"></i>{{ __('Status') }}</label>
                <select id="status" name="status" class="form-select">
                    <option value="">{{ __('All statuses') }}</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-6 col-lg-2">
                <label for="method" class="form-label small fw-medium mb-1"><i class="bi bi-wallet2" aria-hidden="true"></i>{{ __('Method') }}</label>
                <select id="method" name="method" class="form-select">
                    <option value="">{{ __('All methods') }}</option>
                    @foreach ($methods as $method)
                        <option value="{{ $method->value }}" @selected(($filters['method'] ?? '') === $method->value)>{{ $method->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-6 col-lg-2">
                <label for="from" class="form-label small fw-medium mb-1"><i class="bi bi-calendar-event" aria-hidden="true"></i>{{ __('From') }}</label>
                <input id="from" type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="form-control">
            </div>
            <div class="col-sm-6 col-lg-2">
                <label for="to" class="form-label small fw-medium mb-1"><i class="bi bi-calendar-check" aria-hidden="true"></i>{{ __('To') }}</label>
                <input id="to" type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="form-control">
            </div>
            <div class="col-lg-1">
                <button class="btn btn-navy w-100 px-1" type="submit" aria-label="{{ __('Filter') }}"><i class="bi bi-funnel" aria-hidden="true"></i></button>
            </div>
        </div>
    </form>

    <div class="d-card">
        @if ($payments->isEmpty())
            <div class="empty-state"><i class="bi bi-credit-card"></i>{{ __('No payments match these filters.') }}</div>
        @else
            <div class="table-responsive">
                <table class="table d-table align-middle">
                    <thead>
                    <tr><th>{{ __('Order') }}</th><th>{{ __('Customer / merchant') }}</th><th>{{ __('Method') }}</th><th>{{ __('Reference') }}</th><th class="num">{{ __('Amount') }}</th><th>{{ __('Status') }}</th><th>{{ __('Date') }}</th><th>{{ __('Action') }}</th></tr>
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
                            <td class="text-nowrap"><i class="bi {{ $payment->payment_method->icon() }} text-mdms-orange me-1" aria-hidden="true"></i>{{ $payment->payment_method->label() }}</td>
                            <td class="small">{{ $payment->transaction_reference ?: '—' }}</td>
                            <td class="num fw-semibold">{{ $currency }}{{ number_format((float) $payment->amount, 2) }}</td>
                            <td>@include('partials.status-badge', ['status' => $payment->payment_status])</td>
                            <td class="small">{{ $payment->updated_at?->translatedFormat('j M, H:i') }}</td>
                            <td>
                                @if ($payment->payment_status === \App\Enums\PaymentStatus::Pending || $payment->payment_status === \App\Enums\PaymentStatus::Paid)
                                    <form method="POST" action="{{ route('admin.payments.update', $payment) }}" class="d-flex flex-wrap gap-1" style="width: 165px">
                                        @csrf @method('PATCH')
                                        <select name="payment_status" class="form-select form-select-sm" aria-label="{{ __('New status for payment :id', ['id' => $payment->id]) }}">
                                            @if ($payment->payment_status === \App\Enums\PaymentStatus::Pending)
                                                <option value="paid">{{ __('Mark paid') }}</option>
                                                <option value="failed">{{ __('Mark failed') }}</option>
                                            @else
                                                <option value="refunded">{{ __('Mark refunded') }}</option>
                                            @endif
                                        </select>
                                        <input name="transaction_reference" class="form-control form-control-sm flex-grow-1 w-auto" style="min-width: 0; flex-basis: 0" maxlength="150" placeholder="{{ __('Reference') }}" aria-label="{{ __('Transaction reference (optional)') }}">
                                        <button class="btn btn-sm btn-navy text-nowrap" type="submit"><i class="bi bi-check-lg" aria-hidden="true"></i> {{ __('Save') }}</button>
                                    </form>
                                @else
                                    <span class="small text-body-secondary">{{ __('Final') }}</span>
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
