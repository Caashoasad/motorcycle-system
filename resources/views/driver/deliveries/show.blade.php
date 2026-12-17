@extends('layouts.dashboard')

@section('title', $order->order_number)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('driver.deliveries.index') }}">My deliveries</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $order->order_number }}</li>
@endsection

@php
    $cur = config('mdms.currency.symbol');
    $payment = $order->payments->sortByDesc('id')->first();
    $collectCash = $payment && $payment->payment_method->value === 'cash' && $payment->payment_status->value !== 'paid';
@endphp

@section('content')
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="mb-2">@include('driver.partials.gps')</div>
            @include('driver.partials.job-card', ['detailed' => true])

            <div class="d-card mt-3 overflow-hidden">
                <div class="track-map" data-track-url="{{ route('driver.deliveries.tracking', $delivery) }}" data-status-target="#trackStatus"
                     role="img" aria-label="Map of the pickup and drop-off points"></div>
                <div class="px-3 py-2 small text-body-secondary" id="trackStatus">Loading map…</div>
            </div>
            @include('partials.map-assets')

            @if ($collectCash && in_array($delivery->delivery_status->value, ['accepted', 'picked_up', 'on_the_way'], true))
                <div class="info-strip attention mt-3">
                    <i class="bi bi-cash-stack"></i> Collect <strong>{{ $cur }}{{ number_format((float) $order->total_amount, 2) }}</strong> in cash from the customer.
                </div>
            @endif
        </div>

        <div class="col-lg-5">
            <div class="d-card mb-3">
                <div class="d-card-body">
                    <h2 class="d-card-title mb-3">Contacts</h2>
                    @foreach ([
                        ['Pickup', $order->pickup_contact_name ?? $order->merchant?->shop_name, $order->pickup_contact_phone],
                        ['Drop-off', $order->delivery_contact_name, $order->delivery_contact_phone],
                    ] as [$label, $name, $phone])
                        <div class="d-flex align-items-center gap-2 {{ $loop->first ? 'mb-3' : '' }}">
                            <div class="min-w-0">
                                <div class="small text-body-secondary">{{ $label }}</div>
                                <div class="fw-semibold">{{ $name ?? '—' }}</div>
                                <div class="small">{{ $phone ?? 'No phone' }}</div>
                            </div>
                            @if ($phone)
                                <a href="tel:{{ $phone }}" class="btn btn-sm btn-navy ms-auto"><i class="bi bi-telephone"></i> Call</a>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            @if ($order->items->isNotEmpty())
                <div class="d-card mb-3">
                    <div class="d-card-head pb-2"><h2 class="d-card-title">Items to collect</h2></div>
                    @foreach ($order->items as $item)
                        <div class="list-row">
                            <span class="fw-semibold">{{ $item->quantity }}×</span>
                            <span class="flex-grow-1">{{ $item->product_name }}</span>
                        </div>
                    @endforeach
                </div>
            @endif

            <div class="d-card">
                <div class="d-card-body small">
                    <h2 class="d-card-title mb-3">Order</h2>
                    <dl class="row mb-0">
                        <dt class="col-5 fw-normal text-body-secondary">Customer</dt><dd class="col-7">{{ $order->customer?->full_name }}</dd>
                        <dt class="col-5 fw-normal text-body-secondary">Order total</dt><dd class="col-7">{{ $cur }}{{ number_format((float) $order->total_amount, 2) }}</dd>
                        <dt class="col-5 fw-normal text-body-secondary">Payment</dt>
                        <dd class="col-7">{{ $payment?->payment_method->label() ?? '—' }} · {{ $payment?->payment_status->label() }}</dd>
                        <dt class="col-5 fw-normal text-body-secondary">Notes</dt><dd class="col-7 mb-0">{{ $order->notes ?: '—' }}</dd>
                    </dl>
                </div>
            </div>
        </div>
    </div>
@endsection
