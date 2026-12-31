@extends('layouts.dashboard')

@section('title', __('Reports'))

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
        <div>
            <h1 class="page-title"><i class="bi bi-bar-chart-line page-ico" aria-hidden="true"></i>{{ __('Reports') }}</h1>
            <p class="page-sub">{{ __('Order and payment summary, :from to :to.', ['from' => $from->translatedFormat('j M Y'), 'to' => $to->translatedFormat('j M Y')]) }}</p>
        </div>
        <a class="btn btn-outline-secondary" href="{{ route('admin.reports.export', ['from' => $from->toDateString(), 'to' => $to->toDateString()]) }}">
            <i class="bi bi-download me-1"></i> {{ __('Download orders (CSV)') }}
        </a>
    </div>

    <form method="GET" action="{{ route('admin.reports.index') }}" class="d-card p-3 mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-sm-5 col-lg-3">
                <label for="from" class="form-label small fw-medium mb-1"><i class="bi bi-calendar-event" aria-hidden="true"></i>{{ __('From') }}</label>
                <input id="from" type="date" name="from" value="{{ $from->toDateString() }}" class="form-control" required>
                @error('from')<div class="small text-danger mt-1">{{ $message }}</div>@enderror
            </div>
            <div class="col-sm-5 col-lg-3">
                <label for="to" class="form-label small fw-medium mb-1"><i class="bi bi-calendar-check" aria-hidden="true"></i>{{ __('To') }}</label>
                <input id="to" type="date" name="to" value="{{ $to->toDateString() }}" class="form-control" required>
                @error('to')<div class="small text-danger mt-1">{{ $message }}</div>@enderror
            </div>
            <div class="col-sm-2 col-lg-2">
                <button class="btn btn-navy w-100" type="submit"><i class="bi bi-funnel me-1"></i> {{ __('Apply') }}</button>
            </div>
        </div>
    </form>

    <div class="row g-3 mb-3">
        <div class="col-6 col-md-4 col-xl">
            <div class="d-card kpi"><div class="kpi-top"><span class="kpi-name">{{ __('Orders') }}</span><span class="kpi-ico"><i class="bi bi-receipt"></i></span></div>
                <div class="kpi-num">{{ number_format((int) $orderTotals->count) }}</div><div class="kpi-note">{{ __('Created in selected period') }}</div></div>
        </div>
        <div class="col-6 col-md-4 col-xl">
            <div class="d-card kpi"><div class="kpi-top"><span class="kpi-name">{{ __('Order value') }}</span><span class="kpi-ico"><i class="bi bi-bag-check"></i></span></div>
                <div class="kpi-num">{{ config('mdms.currency.symbol') }}{{ number_format((float) $orderTotals->gross, 2) }}</div><div class="kpi-note">{{ __('All order statuses') }}</div></div>
        </div>
        <div class="col-6 col-md-4 col-xl">
            <div class="d-card kpi"><div class="kpi-top"><span class="kpi-name">{{ __('Paid payments') }}</span><span class="kpi-ico"><i class="bi bi-cash-stack"></i></span></div>
                <div class="kpi-num">{{ config('mdms.currency.symbol') }}{{ number_format($paidRevenue, 2) }}</div><div class="kpi-note">{{ __('Payment records marked paid') }}</div></div>
        </div>
        <div class="col-6 col-md-4 col-xl">
            <div class="d-card kpi"><div class="kpi-top"><span class="kpi-name">{{ __('Delivery fees') }}</span><span class="kpi-ico"><i class="bi bi-scooter"></i></span></div>
                <div class="kpi-num">{{ config('mdms.currency.symbol') }}{{ number_format((float) $orderTotals->fees, 2) }}</div><div class="kpi-note">{{ __('Included in order totals') }}</div></div>
        </div>
        <div class="col-6 col-md-4 col-xl">
            <div class="d-card kpi"><div class="kpi-top"><span class="kpi-name">{{ __('System revenue') }}</span><span class="kpi-ico"><i class="bi bi-pie-chart"></i></span></div>
                <div class="kpi-num">{{ config('mdms.currency.symbol') }}{{ number_format((float) $orderTotals->platform_fees + (float) $orderTotals->merchant_commissions, 2) }}</div><div class="kpi-note">{{ __('Delivery cuts + merchant commissions') }}</div></div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-6">
            <div class="d-card h-100">
                <div class="d-card-head"><div><h2 class="d-card-title"><i class="bi bi-list-check" aria-hidden="true"></i>{{ __('Orders by status') }}</h2><p class="d-card-sub">{{ __('Count and total order value') }}</p></div></div>
                @if ($statusRows->isEmpty())
                    <div class="empty-state"><i class="bi bi-receipt"></i>{{ __('No orders in this period.') }}</div>
                @else
                    <div class="table-responsive"><table class="table d-table">
                        <thead><tr><th>{{ __('Status') }}</th><th class="num">{{ __('Orders') }}</th><th class="num">{{ __('Value') }}</th></tr></thead>
                        <tbody>
                        @foreach ($orderStatuses as $status)
                            @if ($row = $statusRows->get($status->value))
                                <tr><td>@include('partials.status-badge', ['status' => $status])</td><td class="num">{{ number_format($row->count) }}</td><td class="num">{{ config('mdms.currency.symbol') }}{{ number_format((float) $row->total, 2) }}</td></tr>
                            @endif
                        @endforeach
                        </tbody>
                    </table></div>
                @endif
            </div>
        </div>

        <div class="col-lg-6">
            <div class="d-card h-100">
                <div class="d-card-head"><div><h2 class="d-card-title"><i class="bi bi-credit-card" aria-hidden="true"></i>{{ __('Payments by status') }}</h2><p class="d-card-sub">{{ __('Payment records created in this period') }}</p></div></div>
                @if ($paymentRows->isEmpty())
                    <div class="empty-state"><i class="bi bi-credit-card"></i>{{ __('No payments in this period.') }}</div>
                @else
                    <div class="table-responsive"><table class="table d-table">
                        <thead><tr><th>{{ __('Status') }}</th><th class="num">{{ __('Payments') }}</th><th class="num">{{ __('Amount') }}</th></tr></thead>
                        <tbody>
                        @foreach ($paymentStatuses as $status)
                            @if ($row = $paymentRows->get($status->value))
                                <tr><td>@include('partials.status-badge', ['status' => $status])</td><td class="num">{{ number_format($row->count) }}</td><td class="num">{{ config('mdms.currency.symbol') }}{{ number_format((float) $row->total, 2) }}</td></tr>
                            @endif
                        @endforeach
                        </tbody>
                    </table></div>
                @endif
            </div>
        </div>

        <div class="col-lg-6">
            <div class="d-card h-100">
                <div class="d-card-head"><div><h2 class="d-card-title"><i class="bi bi-grid" aria-hidden="true"></i>{{ __('Orders by service') }}</h2><p class="d-card-sub">{{ __('Service mix in selected period') }}</p></div></div>
                @if ($serviceRows->isEmpty())
                    <div class="empty-state"><i class="bi bi-grid"></i>{{ __('No service data in this period.') }}</div>
                @else
                    <div class="table-responsive"><table class="table d-table">
                        <thead><tr><th>{{ __('Service') }}</th><th class="num">{{ __('Orders') }}</th><th class="num">{{ __('Value') }}</th></tr></thead>
                        <tbody>
                        @foreach ($orderTypes as $type)
                            @if ($row = $serviceRows->get($type->value))
                                <tr><td><i class="bi {{ $type->icon() }} text-mdms-orange me-2" aria-hidden="true"></i>{{ $type->label() }}</td><td class="num">{{ number_format($row->count) }}</td><td class="num">{{ config('mdms.currency.symbol') }}{{ number_format((float) $row->total, 2) }}</td></tr>
                            @endif
                        @endforeach
                        </tbody>
                    </table></div>
                @endif
            </div>
        </div>

        <div class="col-lg-6">
            <div class="d-card h-100">
                <div class="d-card-head"><div><h2 class="d-card-title"><i class="bi bi-trophy" aria-hidden="true"></i>{{ __('Top merchants') }}</h2><p class="d-card-sub">{{ __('Ranked by order count') }}</p></div></div>
                @if ($topMerchants->isEmpty())
                    <div class="empty-state"><i class="bi bi-shop"></i>{{ __('No merchant orders in this period.') }}</div>
                @else
                    <div class="table-responsive"><table class="table d-table">
                        <thead><tr><th>{{ __('Merchant') }}</th><th class="num">{{ __('Orders') }}</th><th class="num">{{ __('Order value') }}</th></tr></thead>
                        <tbody>
                        @foreach ($topMerchants as $merchant)
                            <tr><td class="fw-semibold">{{ $merchant->shop_name }}</td><td class="num">{{ number_format($merchant->orders_count) }}</td><td class="num">{{ config('mdms.currency.symbol') }}{{ number_format((float) $merchant->orders_sum_total_amount, 2) }}</td></tr>
                        @endforeach
                        </tbody>
                    </table></div>
                @endif
            </div>
        </div>
    </div>
@endsection
