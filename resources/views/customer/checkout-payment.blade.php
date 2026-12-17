@extends('layouts.customer')

@section('title', 'Test payment')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('customer.services') }}">Services</a></li>
    <li class="breadcrumb-item"><a href="{{ route('customer.merchants.show', $merchant) }}">{{ $merchant->shop_name }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('customer.checkout') }}">Checkout</a></li>
    <li class="breadcrumb-item active" aria-current="page">Payment</li>
@endsection

@php($cur = config('mdms.currency.symbol'))

@section('content')
    <h1 class="page-title mb-1">Confirm test payment</h1>
    <p class="page-sub mb-4">Review your order total before sending the order to {{ $merchant->shop_name }}.</p>

    @if (session('status'))
        <div class="alert alert-info">{{ session('status') }}</div>
    @endif

    <div class="alert alert-warning" role="status">
        <i class="bi bi-exclamation-triangle-fill me-1"></i>
        <strong>Golis test mode only.</strong> This simulates a successful payment. No real money is charged or transferred.
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="d-card mb-3">
                <div class="d-card-body">
                    <h2 class="d-card-title mb-3">Delivery details</h2>
                    <div class="mb-2"><strong>Address:</strong> {{ $deliveryData['address'] }}</div>
                    <div><strong>Contact:</strong> {{ $deliveryData['contact_name'] }} · {{ $deliveryData['contact_phone'] }}</div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="d-card">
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
                    <div class="d-flex justify-content-between mb-3"><span class="text-body-secondary">Delivery fee</span><span>{{ $cur }}{{ number_format($deliveryFee, 2) }}</span></div>
                    <div class="d-flex justify-content-between fs-5 fw-bold mb-3">
                        <span>Total to test</span><span class="price">{{ $cur }}{{ number_format($totalAmount, 2) }}</span>
                    </div>
                    <form method="POST" action="{{ route('customer.checkout.test-payment') }}">
                        @csrf
                        <button type="submit" class="btn btn-mdms btn-lg w-100">
                            <i class="bi bi-check-circle me-1"></i> Simulate payment and send order
                        </button>
                    </form>
                    <a href="{{ route('customer.checkout') }}" class="btn btn-link w-100 mt-1">Back to checkout</a>
                </div>
            </div>
        </div>
    </div>
@endsection
