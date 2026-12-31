@extends('layouts.dashboard')

@section('title', __('Orders'))

@php
    $cur = config('mdms.currency.symbol');
    $tabIcons = ['all' => 'bi-list-ul', 'open' => 'bi-hourglass-split', 'on_road' => 'bi-scooter', 'delivered' => 'bi-check2-all', 'cancelled' => 'bi-x-circle'];
    $labels = ['all' => __('All'), 'open' => __('Open'), 'on_road' => __('On the road'), 'delivered' => __('Delivered'), 'cancelled' => __('Cancelled')];
    $keep = array_filter(['type' => $type, 'q' => $q ?: null, 'from' => $from?->toDateString(), 'to' => $to?->toDateString()]);
@endphp

@section('content')
    <div class="mb-4">
        <h1 class="page-title"><i class="bi bi-receipt page-ico" aria-hidden="true"></i>{{ __('Orders') }}</h1>
        <p class="page-sub">{{ __('Every food, shopping, parcel and pickup order, with its full history.') }}</p>
    </div>

    <form method="GET" action="{{ route('admin.orders.index') }}" class="d-card p-3 mb-3" role="search">
        @if ($tab !== 'all')<input type="hidden" name="tab" value="{{ $tab }}">@endif
        <div class="row g-2 align-items-end">
            <div class="col-lg-4">
                <label for="q" class="form-label small fw-medium mb-1"><i class="bi bi-search" aria-hidden="true"></i>{{ __('Search') }}</label>
                <input id="q" type="search" name="q" value="{{ $q }}" class="form-control" placeholder="{{ __('Order no., customer, phone, shop, address') }}">
            </div>
            <div class="col-sm-4 col-lg-2">
                <label for="type" class="form-label small fw-medium mb-1"><i class="bi bi-grid" aria-hidden="true"></i>{{ __('Service') }}</label>
                <select id="type" name="type" class="form-select">
                    <option value="">{{ __('All services') }}</option>
                    @foreach (\App\Enums\OrderType::options() as $value => $label)
                        <option value="{{ $value }}" @selected($type === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-4 col-lg-2">
                <label for="from" class="form-label small fw-medium mb-1"><i class="bi bi-calendar-event" aria-hidden="true"></i>{{ __('From') }}</label>
                <input id="from" type="date" name="from" value="{{ $from?->toDateString() }}" class="form-control">
            </div>
            <div class="col-sm-4 col-lg-2">
                <label for="to" class="form-label small fw-medium mb-1"><i class="bi bi-calendar-check" aria-hidden="true"></i>{{ __('To') }}</label>
                <input id="to" type="date" name="to" value="{{ $to?->toDateString() }}" class="form-control">
            </div>
            <div class="col-lg-2 d-flex gap-2">
                <button class="btn btn-navy flex-grow-1" type="submit"><i class="bi bi-funnel me-1"></i> {{ __('Filter') }}</button>
                @if ($keep)
                    <a href="{{ route('admin.orders.index', array_filter(['tab' => $tab === 'all' ? null : $tab])) }}" class="btn btn-outline-secondary" aria-label="{{ __('Clear filters') }}"><i class="bi bi-x-lg"></i></a>
                @endif
            </div>
        </div>
    </form>

    <ul class="nav nav-pills filter-tabs mb-3">
        @foreach ($labels as $key => $label)
            <li class="nav-item">
                <a href="{{ route('admin.orders.index', $keep + array_filter(['tab' => $key === 'all' ? null : $key])) }}"
                   class="nav-link {{ $tab === $key ? 'active' : '' }}" @if ($tab === $key) aria-current="page" @endif>
                    <i class="bi {{ $tabIcons[$key] }}" aria-hidden="true"></i>{{ $label }} <span class="tab-count">{{ number_format($tabCounts[$key]) }}</span>
                </a>
            </li>
        @endforeach
    </ul>

    <div class="d-card">
        @if ($orders->isEmpty())
            <div class="empty-state"><i class="bi bi-receipt"></i>{{ __('No orders match these filters.') }}</div>
        @else
            <div class="table-responsive">
                <table class="table d-table">
                    <thead>
                    <tr><th>{{ __('Order') }}</th><th>{{ __('Customer') }}</th><th>{{ __('Service') }}</th><th>{{ __('Driver') }}</th><th>{{ __('Status') }}</th><th class="num">{{ __('Total') }}</th><th>{{ __('Placed') }}</th></tr>
                    </thead>
                    <tbody>
                    @foreach ($orders as $order)
                        <tr>
                            <td><a href="{{ route('admin.orders.show', $order) }}" class="fw-semibold">{{ $order->order_number }}</a></td>
                            <td>{{ $order->customer?->full_name ?? '—' }}</td>
                            <td class="small"><i class="bi {{ $order->order_type->icon() }} text-mdms-orange me-1" aria-hidden="true"></i>{{ $order->merchant?->shop_name ?? $order->order_type->label() }}</td>
                            <td class="small">{{ $order->delivery?->driver?->full_name ?? '—' }}</td>
                            <td>@include('partials.status-badge', ['status' => $order->status])</td>
                            <td class="num">{{ $cur }}{{ number_format((float) $order->total_amount, 2) }}</td>
                            <td class="small text-nowrap">{{ $order->created_at->translatedFormat('j M Y, H:i') }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="px-3 pb-3">{{ $orders->links() }}</div>
        @endif
    </div>
@endsection
