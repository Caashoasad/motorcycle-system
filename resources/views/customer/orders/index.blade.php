@extends('layouts.customer')

@section('title', 'My orders')

@php($cur = config('mdms.currency.symbol'))

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <h1 class="page-title mb-1">My orders</h1>
            <p class="page-sub">Every order and delivery request you've placed.</p>
        </div>
        <a href="{{ route('customer.services') }}" class="btn btn-mdms"><i class="bi bi-plus-lg me-1"></i> New order</a>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
        <ul class="nav nav-pills filter-tabs">
            @foreach (['all' => 'All', 'active' => 'Active', 'delivered' => 'Delivered', 'cancelled' => 'Cancelled'] as $key => $label)
                <li class="nav-item">
                    <a href="{{ route('customer.orders.index', array_filter(['filter' => $key === 'all' ? null : $key, 'q' => $q ?: null])) }}"
                       class="nav-link {{ $filter === $key ? 'active' : '' }}" @if ($filter === $key) aria-current="page" @endif>
                        {{ $label }} <span class="tab-count {{ $key === 'active' && $filterCounts[$key] ? 'attention' : '' }}">{{ $filterCounts[$key] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
        <form method="GET" action="{{ route('customer.orders.index') }}" class="ms-md-auto" role="search">
            @if ($filter !== 'all')<input type="hidden" name="filter" value="{{ $filter }}">@endif
            <div class="input-group input-group-sm">
                <span class="input-group-text"><i class="bi bi-search"></i></span>
                <label for="orders-q" class="visually-hidden">Search orders</label>
                <input id="orders-q" type="search" name="q" value="{{ $q }}" class="form-control" placeholder="Order number, shop or address">
            </div>
        </form>
    </div>

    <div class="d-card">
        @if ($orders->isEmpty())
            <div class="empty-state">
                <i class="bi bi-receipt"></i>
                @if ($q !== '' || $filter !== 'all')
                    No orders match. <a href="{{ route('customer.orders.index') }}">Show all orders</a>.
                @else
                    You haven't ordered anything yet. <a href="{{ route('customer.services') }}">Browse services</a>.
                @endif
            </div>
        @else
            <div class="table-responsive">
                <table class="table d-table">
                    <thead>
                    <tr><th>Order</th><th>Service</th><th>Deliver to</th><th>Status</th><th class="num">Total</th><th></th></tr>
                    </thead>
                    <tbody>
                    @foreach ($orders as $order)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $order->order_number }}</div>
                                <div class="small text-body-secondary">{{ $order->created_at->format('j M Y, H:i') }}</div>
                            </td>
                            <td>
                                {{ $order->order_type->label() }}
                                <div class="small text-body-secondary">
                                    {{ $order->merchant?->shop_name ?? '' }}{{ $order->items_count ? " · {$order->items_count} item(s)" : '' }}
                                </div>
                            </td>
                            <td class="small" style="max-width: 260px">{{ \Illuminate\Support\Str::limit($order->delivery_address, 60) }}</td>
                            <td><span class="st-badge {{ $order->status->badge() }}">{{ $order->status->label() }}</span></td>
                            <td class="num fw-semibold">{{ $cur }}{{ number_format((float) $order->total_amount, 2) }}</td>
                            <td class="text-end"><a href="{{ route('customer.orders.show', $order) }}" class="btn btn-sm btn-outline-secondary">View</a></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
    <div class="mt-3">{{ $orders->links() }}</div>
@endsection
