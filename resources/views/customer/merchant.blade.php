@extends('layouts.customer')

@section('title', $merchant->shop_name)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('customer.services') }}">Services</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $merchant->shop_name }}</li>
@endsection

@php($cur = config('mdms.currency.symbol'))

@section('content')
    <div class="d-flex flex-wrap align-items-center gap-3 mb-4">
        <span class="merchant-avatar" style="width:64px;height:64px;font-size:1.4rem">{{ mb_strtoupper(mb_substr($merchant->shop_name, 0, 1)) }}</span>
        <div class="min-w-0">
            <h1 class="page-title mb-1">{{ $merchant->shop_name }}</h1>
            <div class="text-body-secondary small">
                <span class="st-badge info me-2">{{ $merchant->shop_type->label() }}</span>
                <i class="bi bi-geo-alt me-1"></i>{{ $merchant->address }}
            </div>
            @if ($merchant->description)
                <p class="page-sub mt-2 mb-0">{{ $merchant->description }}</p>
            @endif
        </div>
    </div>

    @if ($otherCart)
        <div class="info-strip attention mb-3">
            <i class="bi bi-exclamation-circle"></i>
            <span>Your cart has items from <strong>{{ $otherCart->shop_name }}</strong>. Adding from this shop will start a new cart.</span>
        </div>
    @endif

    <div class="row g-4">
        <div class="col-lg-8">
            <form method="GET" class="mb-3" role="search">
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="search" name="q" value="{{ $q }}" class="form-control" placeholder="Search this menu…"
                           aria-label="Search {{ $merchant->shop_name }}">
                    <button class="btn btn-navy" type="submit">Search</button>
                </div>
            </form>

            @forelse ($products as $category => $items)
                <div class="d-card mb-3">
                    <div class="d-card-head pb-2"><h2 class="d-card-title">{{ $category }}</h2></div>
                    @foreach ($items as $product)
                        <div class="product-row">
                            <div class="product-thumb">
                                @if ($product->image)
                                    <img src="{{ asset('storage/'.$product->image) }}" alt="" class="product-thumb">
                                @else
                                    <i class="bi bi-box-seam"></i>
                                @endif
                            </div>
                            <div class="flex-grow-1 min-w-0">
                                <div class="fw-semibold">{{ $product->product_name }}</div>
                                @if ($product->description)
                                    <div class="small text-body-secondary">{{ \Illuminate\Support\Str::limit($product->description, 110) }}</div>
                                @endif
                            </div>
                            <span class="price">{{ $cur }}{{ number_format((float) $product->price, 2) }}</span>
                            <form method="POST" action="{{ route('customer.cart.add', $product) }}" class="d-flex gap-1">
                                @csrf
                                <input type="number" name="quantity" value="1" min="1" max="{{ \App\Services\Ordering\Cart::MAX_QTY }}"
                                       class="form-control form-control-sm qty-input" aria-label="Quantity of {{ $product->product_name }}">
                                <button class="btn btn-sm btn-navy text-nowrap" type="submit"><i class="bi bi-plus-lg"></i> Add</button>
                            </form>
                        </div>
                    @endforeach
                </div>
            @empty
                <div class="d-card empty-state">
                    <i class="bi bi-box-seam"></i>
                    {{ $q !== '' ? "Nothing on this menu matches “{$q}”." : 'This shop has no items available right now.' }}
                </div>
            @endforelse
        </div>

        {{-- Cart summary --}}
        <div class="col-lg-4">
            <div class="d-card sticky-summary">
                <div class="d-card-head pb-2">
                    <h2 class="d-card-title"><i class="bi bi-cart3 me-1"></i> Your cart</h2>
                </div>
                @if ($cartLines->isEmpty())
                    <div class="empty-state pt-2"><i class="bi bi-cart"></i>Add items to start an order.</div>
                @else
                    @foreach ($cartLines as $line)
                        <div class="list-row">
                            <div class="flex-grow-1 min-w-0">
                                <div class="fw-semibold text-truncate">{{ $line['product']->product_name }}</div>
                                <div class="small text-body-secondary">{{ $cur }}{{ number_format((float) $line['product']->price, 2) }} each</div>
                            </div>
                            <form method="POST" action="{{ route('customer.cart.update', $line['product']->id) }}" class="d-flex align-items-center gap-1">
                                @csrf @method('PATCH')
                                <input type="number" name="quantity" value="{{ $line['quantity'] }}" min="0" max="{{ \App\Services\Ordering\Cart::MAX_QTY }}"
                                       class="form-control form-control-sm qty-input" onchange="this.form.submit()"
                                       aria-label="Quantity of {{ $line['product']->product_name }} (0 removes it)">
                            </form>
                            <span class="price small text-nowrap">{{ $cur }}{{ number_format($line['line_total'], 2) }}</span>
                        </div>
                    @endforeach
                    <div class="d-card-body border-top">
                        <div class="d-flex justify-content-between fw-semibold mb-3">
                            <span>Subtotal</span><span class="price">{{ $cur }}{{ number_format($cartLines->sum('line_total'), 2) }}</span>
                        </div>
                        <a href="{{ route('customer.checkout') }}" class="btn btn-mdms w-100"><i class="bi bi-bag-check me-1"></i> Checkout</a>
                        <form method="POST" action="{{ route('customer.cart.clear') }}" class="mt-2">
                            @csrf @method('DELETE')
                            <button class="btn btn-link btn-sm text-danger w-100" type="submit">Empty cart</button>
                        </form>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
