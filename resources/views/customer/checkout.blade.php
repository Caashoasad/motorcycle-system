@extends('layouts.customer')

@section('title', __('Checkout'))

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('customer.services') }}">{{ __('Services') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('customer.merchants.show', $merchant) }}">{{ $merchant->shop_name }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ __('Checkout') }}</li>
@endsection

@php($cur = config('mdms.currency.symbol'))

@section('content')
    <h1 class="page-title mb-4"><i class="bi bi-bag-check page-ico" aria-hidden="true"></i>{{ __('Checkout') }}</h1>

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
                        <h2 class="d-card-title"><i class="bi bi-receipt" aria-hidden="true"></i>{{ __('Your order from :shop', ['shop' => $merchant->shop_name]) }}</h2>
                        <a href="{{ route('customer.merchants.show', $merchant) }}" class="ms-auto small text-nowrap"><i class="bi bi-pencil me-1" aria-hidden="true"></i>{{ __('Edit') }}</a>
                    </div>
                    @include('customer.partials.order-lines')
                    <div class="d-card-body border-top">
                        <dl class="totals mb-2">
                            <div><dt><i class="bi bi-bag" aria-hidden="true"></i>{{ __('Subtotal') }}</dt><dd>{{ $cur }}{{ number_format($subtotal, 2) }}</dd></div>
                            <div><dt><i class="bi bi-scooter" aria-hidden="true"></i>{{ __('Delivery fee') }}</dt><dd>{{ __('from :price', ['price' => $cur.number_format($baseFee, 2)]) }}</dd></div>
                            <div class="grand"><dt><i class="bi bi-cash-stack" aria-hidden="true"></i>{{ __('Total') }}</dt><dd>{{ __('from :price', ['price' => $cur.number_format($subtotal + $baseFee, 2)]) }}</dd></div>
                        </dl>
                        <p class="small text-body-secondary mb-3">
                            @if ($isFoodOrder)
                                {{ __('Food delivery is :base for the first 4 km, then :km for each additional kilometer.', ['base' => $cur.'1.50', 'km' => $cur.'0.80']) }}
                            @else
                                {{ __('The final fee depends on the distance to your address.') }}
                            @endif
                            {{ __('Delivery is available within :km km.', ['km' => number_format(config('mdms.market.max_delivery_km'))]) }}
                        </p>
                        <button type="submit" class="btn btn-mdms btn-lg w-100" @disabled(! $mockPaymentEnabled)><i class="bi bi-credit-card me-1" aria-hidden="true"></i> {{ __('Continue to payment') }}</button>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
    @include('customer.partials.form-scripts')
@endpush
