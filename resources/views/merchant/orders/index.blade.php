@extends('layouts.dashboard')

@section('title', 'Orders')

@php
    $cur = config('mdms.currency.symbol');
    $labels = ['new' => 'New', 'kitchen' => 'Preparing', 'ready' => 'Ready for pickup', 'out' => 'Out for delivery', 'done' => 'Completed'];
@endphp

@section('content')
    <div class="d-flex flex-wrap align-items-end gap-3 mb-4">
        <div>
            <h1 class="page-title mb-1">Orders</h1>
            <p class="page-sub">Confirm new orders, prepare them and mark them ready for the driver.</p>
        </div>
    </div>

    <ul class="nav nav-pills filter-tabs mb-3" role="tablist">
        @foreach ($labels as $key => $label)
            <li class="nav-item">
                <a href="{{ route('merchant.orders.index', ['tab' => $key]) }}" class="nav-link {{ $tab === $key ? 'active' : '' }}"
                   @if ($tab === $key) aria-current="page" @endif>
                    {{ $label }}
                    <span class="tab-count {{ $key === 'new' && $tabCounts[$key] ? 'attention' : '' }}">{{ $tabCounts[$key] }}</span>
                </a>
            </li>
        @endforeach
    </ul>

    @if ($orders->isEmpty())
        <div class="d-card empty-state py-5">
            <i class="bi bi-receipt"></i>
            {{ $tab === 'new' ? 'No new orders right now. New orders appear here and in your notifications.' : 'Nothing here.' }}
        </div>
    @else
        <div class="row g-3">
            @foreach ($orders as $order)
                <div class="col-xl-6">
                    <div class="d-card h-100 {{ $order->status->value === 'pending' ? 'job-new' : '' }}">
                        <div class="d-card-body d-flex flex-column h-100">
                            <div class="d-flex align-items-start gap-2 mb-2">
                                <div>
                                    <div class="fw-semibold" style="color: var(--d-heading)">{{ $order->order_number }}</div>
                                    <div class="small text-body-secondary">{{ $order->customer?->full_name }} · {{ $order->created_at->format('j M, H:i') }} ({{ $order->created_at->diffForHumans() }})</div>
                                </div>
                                <span class="st-badge {{ $order->status->badge() }} ms-auto">{{ $order->status->label() }}</span>
                            </div>

                            <ul class="list-unstyled small mb-3">
                                @foreach ($order->items as $item)
                                    <li class="d-flex gap-2 py-1 border-bottom">
                                        <span class="fw-semibold">{{ $item->quantity }}×</span>
                                        <span class="flex-grow-1">{{ $item->product_name }}</span>
                                        <span class="text-body-secondary">{{ $cur }}{{ number_format((float) $item->subtotal, 2) }}</span>
                                    </li>
                                @endforeach
                                <li class="d-flex pt-2 fw-semibold"><span class="flex-grow-1">Items total</span><span>{{ $cur }}{{ number_format((float) $order->subtotal, 2) }}</span></li>
                            </ul>
                            @if ($order->notes)
                                <div class="info-strip mb-3"><i class="bi bi-chat-left-text"></i>{{ $order->notes }}</div>
                            @endif
                            @if ($order->delivery?->driver)
                                <div class="small text-body-secondary mb-3"><i class="bi bi-scooter me-1"></i>Driver: <strong class="text-body">{{ $order->delivery->driver->full_name }}</strong>
                                    ({{ $order->delivery->delivery_status->label() }})</div>
                            @endif

                            <div class="d-flex flex-wrap gap-2 mt-auto">
                                @php($next = match ($order->status->value) {
                                    'pending' => ['confirm', 'Confirm order', 'bi-check2-circle'],
                                    'confirmed' => ['prepare', 'Start preparing', 'bi-fire'],
                                    'preparing' => ['ready', 'Ready for pickup', 'bi-bag-check'],
                                    default => null,
                                })
                                @if ($next)
                                    <form method="POST" action="{{ route('merchant.orders.transition', [$order, $next[0]]) }}" class="flex-grow-1">
                                        @csrf @method('PATCH')
                                        <button class="btn btn-mdms w-100" type="submit"><i class="bi {{ $next[2] }} me-1"></i> {{ $next[1] }}</button>
                                    </form>
                                @endif
                                @if ($order->status->value === 'confirmed')
                                    <form method="POST" action="{{ route('merchant.orders.transition', [$order, 'ready']) }}">
                                        @csrf @method('PATCH')
                                        <button class="btn btn-outline-secondary" type="submit">Already ready</button>
                                    </form>
                                @endif
                                @if ($order->status->value === 'pending')
                                    <button class="btn btn-outline-danger" type="button" data-bs-toggle="collapse" data-bs-target="#decline-{{ $order->id }}"
                                            aria-expanded="false" aria-controls="decline-{{ $order->id }}">Decline</button>
                                @endif
                            </div>

                            @if ($order->status->value === 'pending')
                                <form method="POST" action="{{ route('merchant.orders.transition', [$order, 'reject']) }}" class="collapse mt-3" id="decline-{{ $order->id }}">
                                    @csrf @method('PATCH')
                                    <label for="reason-{{ $order->id }}" class="form-label small fw-medium">Why are you declining? The customer will see this.</label>
                                    <div class="input-group">
                                        <input id="reason-{{ $order->id }}" name="reason" maxlength="300" required class="form-control" placeholder="e.g. Item sold out, closing soon">
                                        <button class="btn btn-danger" type="submit">Decline order</button>
                                    </div>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="mt-3">{{ $orders->links() }}</div>
    @endif
@endsection
