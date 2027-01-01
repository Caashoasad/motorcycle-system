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

    @error('reorder') <div class="alert alert-warning"><i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i> {{ $message }}</div> @enderror

    @forelse ($orders as $order)
        @php($itemCount = $order->items->sum('quantity'))
        <article class="d-card order-card">
            <header>
                <i class="bi {{ $order->order_type->icon() }} text-mdms-orange" aria-hidden="true"></i>
                <h2><a href="{{ route('customer.orders.show', $order) }}" class="stretched-link">{{ $order->merchant?->shop_name ?? $order->order_type->label() }}</a></h2>
                @include('partials.status-badge', ['status' => $order->status])
            </header>
            <div class="order-card-body">
                @if ($order->items->isNotEmpty())
                    <div class="order-photos">
                        @foreach ($order->items->take(4) as $item)
                            @include('customer.partials.item-photo')
                        @endforeach
                        @if ($order->items->count() > 4)
                            <span class="item-photo item-more">+{{ $order->items->count() - 4 }}</span>
                        @endif
                    </div>
                    <div class="order-names">{{ $order->items->pluck('product_name')->join(', ') }}</div>
                @else
                    <div class="order-route">
                        <div><i class="bi bi-box-arrow-up" aria-hidden="true"></i>{{ $order->pickup_address }}</div>
                        <div><i class="bi bi-geo-alt" aria-hidden="true"></i>{{ $order->delivery_address }}</div>
                    </div>
                @endif
                <div class="order-sum">
                    <strong>{{ $cur }}{{ number_format((float) $order->total_amount, 2) }}</strong>
                    @if ($itemCount)<span>{{ trans_choice(':count item|:count items', $itemCount) }}</span>@endif
                </div>
            </div>
            <footer>
                <span class="small text-body-secondary">{{ $order->created_at->translatedFormat('j M Y, H:i') }}<span class="d-none d-md-inline ms-3">{{ $order->order_number }}</span></span>
                @if ($order->status->isFinal() && $order->items->isNotEmpty())
                    <form method="POST" action="{{ route('customer.orders.reorder', $order) }}">
                        @csrf
                        <button class="btn btn-sm btn-outline-secondary" type="submit"><i class="bi bi-arrow-repeat me-1" aria-hidden="true"></i>{{ __('Order again') }}</button>
                    </form>
                @elseif (! $order->status->isFinal())
                    <span class="btn btn-sm btn-mdms" aria-hidden="true"><i class="bi bi-scooter me-1"></i>{{ __('Track order') }}</span>
                @endif
            </footer>
        </article>
    @empty
        <div class="d-card empty-state">
            <i class="bi bi-receipt" aria-hidden="true"></i>
            @if ($q !== '' || $filter !== 'all')
                {{ __('No orders match.') }} <a href="{{ route('customer.orders.index') }}">{{ __('Show all orders') }}</a>
            @else
                {{ __('No orders yet.') }} <a href="{{ route('customer.services') }}">{{ __('Place your first order') }}</a>
            @endif
        </div>
    @endforelse
    <div class="mt-3">{{ $orders->links() }}</div>
@endsection
