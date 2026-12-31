@extends('layouts.customer')

@section('title', __('Services'))

@section('content')
    <h1 class="page-title mb-3"><i class="bi bi-grid page-ico" aria-hidden="true"></i>{{ __('What do you need delivered?') }}</h1>
    <form method="GET" action="{{ route('customer.services') }}" role="search" class="search">
        @if ($type)<input type="hidden" name="type" value="{{ $type }}">@endif
        <label for="q"><i class="bi bi-search" aria-hidden="true"></i><span class="visually-hidden">{{ __('Search food, shops and products') }}</span></label>
        <input id="q" type="search" name="q" value="{{ $q }}" placeholder="{{ __('Search food or shops') }}" autocomplete="off">
        <button class="btn btn-mdms px-4" type="submit"><i class="bi bi-search me-1" aria-hidden="true"></i> {{ __('Search') }}</button>
    </form>
    <nav class="type-tabs" aria-label="{{ __('Filter by business type') }}">
        @foreach ([null => ['bi-grid', __('All')], 'restaurant' => ['bi-egg-fried', __('Restaurants')], 'shop' => ['bi-basket', __('Shops')]] as $value => [$icon, $label])
            @php($on = (string) $type === (string) $value)
            <a href="{{ route('customer.services', array_filter(['q' => $q, 'type' => $value])) }}" class="{{ $on ? 'active' : '' }}" @if ($on) aria-current="page" @endif><i class="bi {{ $icon }}" aria-hidden="true"></i>{{ $label }}</a>
        @endforeach
    </nav>

    @if ($q !== '')
        <p class="text-body-secondary">
            {{ __('Results for “:query”.', ['query' => $q]) }}
            <a href="{{ route('customer.services', array_filter(['type' => $type])) }}"><i class="bi bi-x-lg me-1" aria-hidden="true"></i> {{ __('Clear search') }}</a>
        </p>
    @endif

    {{-- The service list would only repeat the filter once a business type is chosen. --}}
    @if ($services->isNotEmpty() && ! $type)
        @include('partials.services-bar', ['services' => $services->map(fn ($s) => $s + [
            'href' => isset($s['route'])
                ? route('customer.request.create', ['type' => $s['route']])
                : route('customer.services', $s['target']),
        ])])
    @endif

    @if ($products->isNotEmpty())
        <div class="section-head"><h2><i class="bi bi-box-seam" aria-hidden="true"></i>{{ __('Products') }}</h2></div>
        <div class="dishes dishes-4">
            @foreach ($products as $product)
                @include('customer.partials.product-card', ['showShop' => true])
            @endforeach
        </div>
    @endif

    <div class="section-head">
        <h2><i class="bi bi-shop" aria-hidden="true"></i>{{ $type === 'restaurant' ? __('Restaurants') : ($type === 'shop' ? __('Shops') : __('Restaurants and shops')) }}</h2>
    </div>
    @if ($merchants->isNotEmpty())
        <div class="shops">
            @foreach ($merchants as $m)
                @include('customer.partials.shop-card', ['merchant' => $m])
            @endforeach
        </div>
        <div class="mt-4">{{ $merchants->links() }}</div>
    @elseif ($q !== '')
        <div class="d-card empty-state">
            <i class="bi bi-search" aria-hidden="true"></i>
            {{ __('No restaurants or shops match “:query”. Try a shorter word.', ['query' => $q]) }}
        </div>
    @else
        @include('customer.partials.no-shops')
    @endif
@endsection
