@extends('layouts.customer')

@section('title', 'Checkout')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('customer.services') }}">Services</a></li>
    <li class="breadcrumb-item"><a href="{{ route('customer.merchants.show', $merchant) }}">{{ $merchant->shop_name }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">Checkout</li>
@endsection

@php($cur = config('mdms.currency.symbol'))

@section('content')
    <h1 class="page-title mb-1">Checkout</h1>
    <p class="page-sub mb-4">Tell us where to deliver and how to reach you.</p>

    @error('cart')
        <div class="alert alert-danger">{{ $message }}</div>
    @enderror

    <form method="POST" action="{{ route('customer.checkout.store') }}" class="js-once" novalidate>
        @csrf
        <div class="row g-4">
            <div class="col-lg-7">
                @include('customer.partials.delivery-details', ['step' => 1])
                @include('customer.partials.payment', ['step' => 2, 'mockPaymentEnabled' => $mockPaymentEnabled])
            </div>

            <div class="col-lg-5">
                <div class="d-card sticky-summary">
                    <div class="d-card-head pb-2">
                        <div>
                            <h2 class="d-card-title">Order summary</h2>
                            <p class="d-card-sub">{{ $merchant->shop_name }}</p>
                        </div>
                    </div>
                    @foreach ($lines as $line)
                        <div class="list-row">
                            <span class="st-badge secondary">{{ $line['quantity'] }}×</span>
                            <span class="flex-grow-1 min-w-0 text-truncate">{{ $line['product']->product_name }}</span>
                            <span class="price small">{{ $cur }}{{ number_format($line['line_total'], 2) }}</span>
                        </div>
                    @endforeach
                    <div class="d-card-body border-top">
                        <div class="d-flex justify-content-between mb-1"><span class="text-body-secondary">Subtotal</span><span>{{ $cur }}{{ number_format($subtotal, 2) }}</span></div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-body-secondary">Delivery fee</span><span>from {{ $cur }}{{ number_format($baseFee, 2) }}</span>
                        </div>
                        @if ($isFoodOrder)
                            <p class="small text-body-tertiary mb-3">Food delivery is {{ $cur }}1.50 for the first 4 km, then {{ $cur }}0.80 for each additional kilometer. Delivery is available within {{ number_format(config('mdms.market.max_delivery_km')) }} km.</p>
                        @else
                            <p class="small text-body-tertiary mb-3">The final fee depends on the distance to your address. Delivery is available within {{ number_format(config('mdms.market.max_delivery_km')) }} km.</p>
                        @endif
                        <div class="d-flex justify-content-between fs-5 fw-bold mb-3">
                            <span>Total</span><span class="price">from {{ $cur }}{{ number_format($subtotal + $baseFee, 2) }}</span>
                        </div>
                        <button type="submit" class="btn btn-mdms btn-lg w-100" @disabled(! $mockPaymentEnabled)>
                            <i class="bi bi-credit-card me-1"></i> Continue to payment
                        </button>
                        <a href="{{ route('customer.merchants.show', $merchant) }}" class="btn btn-link w-100 mt-1">Edit cart</a>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
    @include('customer.partials.form-scripts')
@endpush
