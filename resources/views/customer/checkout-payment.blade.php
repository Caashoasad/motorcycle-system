@extends('layouts.customer')

@section('title', __('Test payment'))

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('customer.merchants.show', $merchant) }}">{{ $merchant->shop_name }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('customer.checkout') }}">{{ __('Checkout') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ __('Payment') }}</li>
@endsection

@php($cur = config('mdms.currency.symbol'))

@section('content')
    <h1 class="page-title"><i class="bi bi-credit-card page-ico" aria-hidden="true"></i>{{ __('Confirm test payment') }}</h1>
    <p class="page-sub mb-4">{{ __('Check the total, then send the order to :shop.', ['shop' => $merchant->shop_name]) }}</p>

    <div class="alert alert-warning" role="status">
        <i class="bi bi-info-circle me-1" aria-hidden="true"></i> <strong>{{ __('Golis test mode only.') }}</strong> {{ __('This simulates a successful payment. No real money is charged or transferred.') }}
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="d-card">
                <div class="d-card-body">
                    <h2 class="d-card-title mb-3"><i class="bi bi-geo-alt" aria-hidden="true"></i>{{ __('Delivery details') }}</h2>
                    <dl class="mb-0">
                        <dt class="fw-normal text-body-secondary"><i class="bi bi-signpost-2" aria-hidden="true"></i>{{ __('Address') }}</dt><dd class="mb-3">{{ $deliveryData['address'] }}</dd>
                        <dt class="fw-normal text-body-secondary"><i class="bi bi-telephone" aria-hidden="true"></i>{{ __('Contact') }}</dt><dd class="mb-0">{{ $deliveryData['contact_name'] }}, {{ $deliveryData['contact_phone'] }}</dd>
                    </dl>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="d-card">
                <div class="d-card-head pb-2"><h2 class="d-card-title"><i class="bi bi-receipt" aria-hidden="true"></i>{{ __('Your order from :shop', ['shop' => $merchant->shop_name]) }}</h2></div>
                @include('customer.partials.order-lines')
                <div class="d-card-body border-top">
                    <dl class="totals mb-3">
                        <div><dt><i class="bi bi-bag" aria-hidden="true"></i>{{ __('Subtotal') }}</dt><dd>{{ $cur }}{{ number_format($subtotal, 2) }}</dd></div>
                        <div><dt><i class="bi bi-scooter" aria-hidden="true"></i>{{ __('Delivery fee') }}</dt><dd>{{ $cur }}{{ number_format($deliveryFee, 2) }}</dd></div>
                        <div class="grand"><dt><i class="bi bi-cash-stack" aria-hidden="true"></i>{{ __('Total to test') }}</dt><dd>{{ $cur }}{{ number_format($totalAmount, 2) }}</dd></div>
                    </dl>
                    <form method="POST" action="{{ route('customer.checkout.test-payment') }}">
                        @csrf
                        <button type="submit" class="btn btn-mdms btn-lg w-100"><i class="bi bi-send me-1" aria-hidden="true"></i> {{ __('Simulate payment and send order') }}</button>
                    </form>
                    <a href="{{ route('customer.checkout') }}" class="btn btn-link w-100 mt-1"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>{{ __('Back to checkout') }}</a>
                </div>
            </div>
        </div>
    </div>
@endsection
