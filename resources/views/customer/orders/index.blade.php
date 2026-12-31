@extends('layouts.customer')

@section('title', __('My orders'))

@php($cur = config('mdms.currency.symbol'))

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <h1 class="page-title mb-0"><i class="bi bi-receipt page-ico" aria-hidden="true"></i>{{ __('My orders') }}</h1>
        <a href="{{ route('customer.services') }}" class="btn btn-mdms"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i> {{ __('New order') }}</a>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-3 mb-3">
        <ul class="nav nav-pills filter-tabs">
            @foreach (['all' => ['bi-list-ul', __('All')], 'active' => ['bi-scooter', __('Active')], 'delivered' => ['bi-check2-all', __('Delivered')], 'cancelled' => ['bi-x-circle', __('Cancelled')]] as $key => [$icon, $label])
                <li class="nav-item">
                    <a href="{{ route('customer.orders.index', array_filter(['filter' => $key === 'all' ? null : $key, 'q' => $q ?: null])) }}"
                       class="nav-link {{ $filter === $key ? 'active' : '' }}" @if ($filter === $key) aria-current="page" @endif>
                        <i class="bi {{ $icon }}" aria-hidden="true"></i>{{ $label }} <span class="tab-count {{ $key === 'active' && $filterCounts[$key] ? 'attention' : '' }}">{{ $filterCounts[$key] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
        <form method="GET" action="{{ route('customer.orders.index') }}" class="ms-md-auto flex-grow-1 flex-md-grow-0" role="search">
            @if ($filter !== 'all')<input type="hidden" name="filter" value="{{ $filter }}">@endif
            <label for="orders-q" class="visually-hidden">{{ __('Search orders') }}</label>
            <input id="orders-q" type="search" name="q" value="{{ $q }}" class="form-control" style="min-width: 270px" placeholder="{{ __('Order number, shop or address') }}">
        </form>
    </div>

    <div class="d-card">
        @forelse ($orders as $order)
            <a href="{{ route('customer.orders.show', $order) }}" class="list-row text-decoration-none text-reset">
                <span class="kpi-ico"><i class="bi {{ $order->order_type->icon() }}" aria-hidden="true"></i></span>
                <div class="flex-grow-1 min-w-0">
                    <div class="fw-semibold text-truncate">{{ $order->merchant?->shop_name ?? $order->order_type->label() }}</div>
                    <div class="small text-body-secondary text-truncate"><i class="bi bi-geo-alt me-1" aria-hidden="true"></i>{{ __('to :address', ['address' => $order->delivery_address]) }}</div>
                    <div class="small text-body-secondary"><i class="bi bi-clock me-1" aria-hidden="true"></i>{{ $order->created_at->translatedFormat('j M Y, H:i') }} <span class="d-none d-md-inline ms-2">{{ $order->order_number }}</span></div>
                </div>
                <div class="text-end flex-shrink-0">
                    <div class="price mb-1">{{ $cur }}{{ number_format((float) $order->total_amount, 2) }}</div>
                    @include('partials.status-badge', ['status' => $order->status])
                </div>
            </a>
        @empty
            <div class="empty-state">
                <i class="bi bi-receipt" aria-hidden="true"></i>
                @if ($q !== '' || $filter !== 'all')
                    {{ __('No orders match.') }} <a href="{{ route('customer.orders.index') }}">{{ __('Show all orders') }}</a>
                @else
                    {{ __('No orders yet.') }} <a href="{{ route('customer.services') }}">{{ __('Place your first order') }}</a>
                @endif
            </div>
        @endforelse
    </div>
    <div class="mt-3">{{ $orders->links() }}</div>
@endsection
