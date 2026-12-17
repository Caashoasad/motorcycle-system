@extends('layouts.customer')

@section('title', 'Services')

@php($cur = config('mdms.currency.symbol'))

@section('content')
    {{-- ================= Search ================= --}}
    <section class="search-hero mb-4">
        <h1>What do you need delivered?</h1>
        <p>Search our services, restaurants, shops and products across {{ config('mdms.market.city') }}.</p>
        <form method="GET" action="{{ route('customer.services') }}" role="search">
            @if ($type)<input type="hidden" name="type" value="{{ $type }}">@endif
            <div class="search-box">
                <i class="bi bi-search"></i>
                <label for="q" class="visually-hidden">Search services, shops and products</label>
                <input id="q" type="search" name="q" value="{{ $q }}" class="form-control"
                       placeholder="Try “pizza”, “groceries”, “send a parcel”…" autocomplete="off">
                <button class="btn btn-mdms px-4" type="submit">Search</button>
            </div>
        </form>
        <div class="filter-chips" aria-label="Filter by business type">
            <a href="{{ route('customer.services', array_filter(['q' => $q])) }}" class="{{ ! $type ? 'active' : '' }}">All</a>
            <a href="{{ route('customer.services', array_filter(['q' => $q, 'type' => 'restaurant'])) }}" class="{{ $type === 'restaurant' ? 'active' : '' }}">
                <i class="bi bi-egg-fried me-1"></i>Restaurants</a>
            <a href="{{ route('customer.services', array_filter(['q' => $q, 'type' => 'shop'])) }}" class="{{ $type === 'shop' ? 'active' : '' }}">
                <i class="bi bi-basket2 me-1"></i>Shops</a>
        </div>
    </section>

    @if ($q !== '')
        <p class="text-body-secondary mb-3">
            Results for <strong class="text-body">“{{ $q }}”</strong>
            · <a href="{{ route('customer.services', array_filter(['type' => $type])) }}">clear search</a>
        </p>
    @endif

    {{-- ================= Our services ================= --}}
    @if ($services->isNotEmpty())
        <h2 class="h6 text-uppercase text-body-secondary fw-semibold mb-3" style="letter-spacing:.06em">Our services</h2>
        <div class="row g-3 mb-4">
            @foreach ($services as $s)
                @php($href = isset($s['route'])
                    ? route('customer.request.create', ['type' => $s['route']])
                    : route('customer.services', $s['target'] + array_filter(['q' => $q ?: null])))
                <div class="col-6 col-xl-3">
                    <a href="{{ $href }}" class="svc-tile">
                        <span class="ico"><i class="bi {{ $s['icon'] }}"></i></span>
                        <h3>{{ $s['title'] }}</h3>
                        <p class="d-none d-sm-block">{{ $s['text'] }}</p>
                        <div class="foot">
                            <span class="from">
                                @if ($s['from'] !== null) Delivery from <strong>{{ $cur }}{{ number_format($s['from'], 2) }}</strong> @else {{ $s['cta'] }} @endif
                            </span>
                            <span class="go" aria-hidden="true"><i class="bi bi-arrow-right"></i></span>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>
    @endif

    {{-- ================= Matching products ================= --}}
    @if ($products->isNotEmpty())
        <h2 class="h6 text-uppercase text-body-secondary fw-semibold mb-3" style="letter-spacing:.06em">Products</h2>
        <div class="d-card mb-4">
            @foreach ($products as $product)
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
                        <a href="{{ route('customer.merchants.show', $product->merchant) }}" class="small">{{ $product->merchant->shop_name }}</a>
                    </div>
                    <span class="price">{{ $cur }}{{ number_format((float) $product->price, 2) }}</span>
                    <form method="POST" action="{{ route('customer.cart.add', $product) }}">
                        @csrf
                        <button class="btn btn-sm btn-navy" type="submit"><i class="bi bi-plus-lg"></i> Add</button>
                    </form>
                </div>
            @endforeach
        </div>
    @endif

    {{-- ================= Restaurants & shops ================= --}}
    <h2 class="h6 text-uppercase text-body-secondary fw-semibold mb-3" style="letter-spacing:.06em">
        {{ $type === 'restaurant' ? 'Restaurants' : ($type === 'shop' ? 'Shops' : 'Restaurants & shops') }}
    </h2>
    @if ($merchants->isEmpty())
        <div class="d-card empty-state">
            <i class="bi bi-shop"></i>
            @if ($q !== '')
                No restaurants or shops match “{{ $q }}”.
            @else
                No restaurants or shops are open on {{ config('mdms.brand.name') }} yet. Meanwhile you can still
                <a href="{{ route('customer.request.create', ['type' => 'parcel_delivery']) }}">send a parcel</a> or
                <a href="{{ route('customer.request.create', ['type' => 'personal_pickup']) }}">request a pickup</a>.
            @endif
        </div>
    @else
        <div class="row g-3">
            @foreach ($merchants as $m)
                <div class="col-sm-6 col-lg-4">
                    <a href="{{ route('customer.merchants.show', $m) }}" class="shop-card">
                        <div class="shop-cover {{ $m->shop_type->value }}">
                            <span class="type"><i class="bi {{ $m->shop_type->value === 'restaurant' ? 'bi-egg-fried' : 'bi-basket2' }} me-1"></i>{{ $m->shop_type->label() }}</span>
                        </div>
                        <span class="shop-logo">{{ mb_strtoupper(mb_substr($m->shop_name, 0, 1)) }}</span>
                        <div class="shop-body">
                            <div class="name text-truncate">{{ $m->shop_name }}</div>
                            <div class="meta text-truncate"><i class="bi bi-geo-alt me-1"></i>{{ $m->address }}</div>
                            <div class="meta mt-1"><i class="bi bi-grid me-1"></i>{{ $m->products_count }} item{{ $m->products_count === 1 ? '' : 's' }} available</div>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>
        <div class="mt-3">{{ $merchants->links() }}</div>
    @endif
@endsection
