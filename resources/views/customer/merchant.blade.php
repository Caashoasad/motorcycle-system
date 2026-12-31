@extends('layouts.customer')

@section('title', $merchant->shop_name)
@section('body-class', $cartLines->isNotEmpty() ? 'has-cart-bar' : '')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('customer.services') }}">{{ __('Services') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $merchant->shop_name }}</li>
@endsection

@php
    $cur = config('mdms.currency.symbol');
    $cartTotal = $cur.number_format($cartLines->sum('line_total'), 2);
@endphp

@section('content')
    <h1 class="page-title">{{ $merchant->shop_name }}</h1>
    <p class="page-sub">{{ $merchant->shop_type->label() }}, {{ $merchant->address }}</p>
    @if ($merchant->description)
        <p class="mt-2 mb-0">{{ $merchant->description }}</p>
    @endif

    @if ($otherCart)
        <div class="alert alert-warning mt-3 mb-0" role="status">
            {{ __('Your cart has items from :shop. Adding from this shop will start a new cart.', ['shop' => $otherCart->shop_name]) }}
        </div>
    @endif

    <div class="row g-4 g-xl-5 mt-0">
        <div class="col-lg-8">
            <form method="GET" class="search" role="search">
                <label for="menu-q"><i class="bi bi-search" aria-hidden="true"></i><span class="visually-hidden">{{ __('Search this menu') }}</span></label>
                <input id="menu-q" type="search" name="q" value="{{ $q }}" placeholder="{{ __('Search this menu') }}">
                <button class="btn btn-navy" type="submit">{{ __('Search') }}</button>
            </form>

            @forelse ($products as $category => $items)
                <h2 class="menu-head">{{ __($category) }}</h2>
                <div class="dishes">
                    @foreach ($items as $product)
                        @include('customer.partials.product-card', ['product' => $product->setRelation('merchant', $merchant)])
                    @endforeach
                </div>
            @empty
                <div class="d-card empty-state mt-4">
                    <i class="bi bi-box-seam" aria-hidden="true"></i>
                    {{ $q !== '' ? __('Nothing on this menu matches “:query”.', ['query' => $q]) : __('This shop has no items available right now.') }}
                </div>
            @endforelse
        </div>

        {{-- Cart --}}
        <div class="col-lg-4">
            <div class="d-card sticky-summary">
                <div class="d-card-head pb-2"><h2 class="d-card-title">{{ __('Your cart') }}</h2></div>
                @if ($cartLines->isEmpty())
                    <div class="empty-state pt-3"><i class="bi bi-bag" aria-hidden="true"></i>{{ __('Add items to start an order.') }}</div>
                @else
                    @foreach ($cartLines as $line)
                        <div class="list-row">
                            <div class="flex-grow-1 min-w-0">
                                <div class="fw-medium">{{ $line['product']->product_name }}</div>
                                <div class="small text-body-secondary">{{ $cur }}{{ number_format($line['line_total'], 2) }}</div>
                            </div>
                            <form method="POST" action="{{ route('customer.cart.update', $line['product']->id) }}" class="stepper">
                                @csrf @method('PATCH')
                                <button type="submit" name="quantity" value="{{ $line['quantity'] - 1 }}" aria-label="{{ __('One less :product', ['product' => $line['product']->product_name]) }}"><i class="bi {{ $line['quantity'] === 1 ? 'bi-trash' : 'bi-dash-lg' }}"></i></button>
                                <output>{{ $line['quantity'] }}</output>
                                <button type="submit" name="quantity" value="{{ $line['quantity'] + 1 }}" @disabled($line['quantity'] >= \App\Services\Ordering\Cart::MAX_QTY) aria-label="{{ __('One more :product', ['product' => $line['product']->product_name]) }}"><i class="bi bi-plus-lg"></i></button>
                            </form>
                        </div>
                    @endforeach
                    <div class="d-card-body border-top">
                        <dl class="totals mb-3"><div><dt>{{ __('Subtotal') }}</dt><dd class="fw-semibold">{{ $cartTotal }}</dd></div></dl>
                        <a href="{{ route('customer.checkout') }}" class="btn btn-mdms btn-lg w-100">{{ __('Checkout') }}</a>
                        <form method="POST" action="{{ route('customer.cart.clear') }}" class="mt-2">
                            @csrf @method('DELETE')
                            <button class="btn btn-link btn-sm w-100" type="submit">{{ __('Empty cart') }}</button>
                        </form>
                    </div>
                @endif
            </div>
        </div>
    </div>

    @if ($cartLines->isNotEmpty())
        <a href="{{ route('customer.checkout') }}" class="cart-bar d-lg-none"><span>{{ __('Checkout') }}</span><span>{{ $cartTotal }}</span></a>
    @endif
@endsection
