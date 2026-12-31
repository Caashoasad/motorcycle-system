@extends('layouts.customer')

@section('title', __('Services'))

@section('content')
    <h1 class="page-title mb-3">{{ __('What do you need delivered?') }}</h1>
    <form method="GET" action="{{ route('customer.services') }}" role="search" class="search">
        @if ($type)<input type="hidden" name="type" value="{{ $type }}">@endif
        <label for="q"><i class="bi bi-search" aria-hidden="true"></i><span class="visually-hidden">{{ __('Search food, shops and products') }}</span></label>
        <input id="q" type="search" name="q" value="{{ $q }}" placeholder="{{ __('Search food or shops') }}" autocomplete="off">
        <button class="btn btn-mdms px-4" type="submit">{{ __('Search') }}</button>
    </form>
    <nav class="type-tabs" aria-label="{{ __('Filter by business type') }}">
        @foreach ([null => __('All'), 'restaurant' => __('Restaurants'), 'shop' => __('Shops')] as $value => $label)
            @php($on = (string) $type === (string) $value)
            <a href="{{ route('customer.services', array_filter(['q' => $q, 'type' => $value])) }}" class="{{ $on ? 'active' : '' }}" @if ($on) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>

    @if ($q !== '')
        <p class="text-body-secondary">
            {{ __('Results for “:query”.', ['query' => $q]) }}
            <a href="{{ route('customer.services', array_filter(['type' => $type])) }}">{{ __('Clear search') }}</a>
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
        <div class="section-head"><h2>{{ __('Products') }}</h2></div>
        <div class="dishes dishes-4">
            @foreach ($products as $product)
                @include('customer.partials.product-card', ['showShop' => true])
            @endforeach
        </div>
    @endif

    <div class="section-head">
        <h2>{{ $type === 'restaurant' ? __('Restaurants') : ($type === 'shop' ? __('Shops') : __('Restaurants and shops')) }}</h2>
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
