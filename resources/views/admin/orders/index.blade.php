@extends('layouts.dashboard')

@section('title', 'Orders')

@php
    $cur = config('mdms.currency.symbol');
    $labels = ['all' => 'All', 'open' => 'Open', 'on_road' => 'On the road', 'delivered' => 'Delivered', 'cancelled' => 'Cancelled'];
    $keep = array_filter(['type' => $type, 'q' => $q ?: null, 'from' => $from?->toDateString(), 'to' => $to?->toDateString()]);
@endphp

@section('content')
    <div class="mb-4">
        <div class="page-eyebrow">Operations</div>
        <h1 class="page-title">Orders</h1>
        <p class="page-sub">Every food, shopping, parcel and pickup order, with its full history.</p>
    </div>

    <form method="GET" action="{{ route('admin.orders.index') }}" class="d-card p-3 mb-3" role="search">
        @if ($tab !== 'all')<input type="hidden" name="tab" value="{{ $tab }}">@endif
        <div class="row g-2 align-items-end">
            <div class="col-lg-4">
                <label for="q" class="form-label small fw-medium mb-1">Search</label>
                <input id="q" type="search" name="q" value="{{ $q }}" class="form-control" placeholder="Order no., customer, phone, shop, address">
            </div>
            <div class="col-sm-4 col-lg-2">
                <label for="type" class="form-label small fw-medium mb-1">Service</label>
                <select id="type" name="type" class="form-select">
                    <option value="">All services</option>
                    @foreach (\App\Enums\OrderType::options() as $value => $label)
                        <option value="{{ $value }}" @selected($type === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-4 col-lg-2">
                <label for="from" class="form-label small fw-medium mb-1">From</label>
                <input id="from" type="date" name="from" value="{{ $from?->toDateString() }}" class="form-control">
            </div>
            <div class="col-sm-4 col-lg-2">
                <label for="to" class="form-label small fw-medium mb-1">To</label>
                <input id="to" type="date" name="to" value="{{ $to?->toDateString() }}" class="form-control">
            </div>
            <div class="col-lg-2 d-flex gap-2">
                <button class="btn btn-navy flex-grow-1" type="submit"><i class="bi bi-funnel me-1"></i> Filter</button>
                @if ($keep)
                    <a href="{{ route('admin.orders.index', array_filter(['tab' => $tab === 'all' ? null : $tab])) }}" class="btn btn-outline-secondary" aria-label="Clear filters"><i class="bi bi-x-lg"></i></a>
                @endif
            </div>
        </div>
    </form>

    <ul class="nav nav-pills filter-tabs mb-3">
        @foreach ($labels as $key => $label)
            <li class="nav-item">
                <a href="{{ route('admin.orders.index', $keep + array_filter(['tab' => $key === 'all' ? null : $key])) }}"
                   class="nav-link {{ $tab === $key ? 'active' : '' }}" @if ($tab === $key) aria-current="page" @endif>
                    {{ $label }} <span class="tab-count">{{ number_format($tabCounts[$key]) }}</span>
                </a>
            </li>
        @endforeach
    </ul>

    <div class="d-card">
        @if ($orders->isEmpty())
            <div class="empty-state"><i class="bi bi-receipt"></i>No orders match these filters.</div>
        @else
            <div class="table-responsive">
                <table class="table d-table">
                    <thead>
                    <tr><th>Order</th><th>Customer</th><th>Service</th><th>Driver</th><th>Status</th><th class="num">Total</th><th>Placed</th></tr>
                    </thead>
                    <tbody>
                    @foreach ($orders as $order)
                        <tr>
                            <td><a href="{{ route('admin.orders.show', $order) }}" class="fw-semibold">{{ $order->order_number }}</a></td>
                            <td>{{ $order->customer?->full_name ?? '—' }}</td>
                            <td class="small">{{ $order->merchant?->shop_name ?? $order->order_type->label() }}</td>
                            <td class="small">{{ $order->delivery?->driver?->full_name ?? '—' }}</td>
                            <td><span class="st-badge {{ $order->status->badge() }}">{{ $order->status->label() }}</span></td>
                            <td class="num">{{ $cur }}{{ number_format((float) $order->total_amount, 2) }}</td>
                            <td class="small text-nowrap">{{ $order->created_at->format('j M Y, H:i') }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="px-3 pb-3">{{ $orders->links() }}</div>
        @endif
    </div>
@endsection
