@extends('layouts.app')

@section('title', __('Delivery in :city', ['city' => config('mdms.market.city')]))

@php
    $cur = config('mdms.currency.symbol');
@endphp

@section('content')
    {{-- ================= Hero ================= --}}
    <section class="hero">
        <div class="container">
            <div class="hero-copy">
                <h1>{{ __('Food and shopping, at your door.') }}</h1>
                <p class="hero-lead">{{ __('Order from restaurants and shops in :city. A motorcycle brings it to you.', ['city' => config('mdms.market.city')]) }}</p>
                @if ($isStaff)
                    <a href="{{ route('dashboard') }}" class="btn btn-mdms btn-lg">{{ __('Open your dashboard') }}</a>
                @else
                    {{-- Guests are sent to sign in (or register) first, then straight back to their search. --}}
                    <form method="GET" action="{{ route('customer.services') }}" role="search" class="search">
                        <label for="home-q"><i class="bi bi-search" aria-hidden="true"></i><span class="visually-hidden">{{ __('Search food, shops and products') }}</span></label>
                        <input id="home-q" type="search" name="q" placeholder="{{ __('Search food or shops') }}" autocomplete="off">
                        <button class="btn btn-mdms" type="submit">{{ __('Search') }}</button>
                    </form>
                    <p class="mt-3 mb-0"><a href="{{ route('customer.services') }}" class="fw-medium">{{ __('Order now') }}</a> <span class="text-muted">{{ __('or see everything we deliver.') }}</span></p>
                @endif
            </div>
        </div>
        <div class="hero-media">
            <img src="{{ asset('img/site/hero-rider.webp') }}" alt="{{ __('OOGGO rider on a motorcycle with a delivery box') }}" width="1344" height="756" fetchpriority="high">
            {{-- The logo's speed lines, trailing behind the rider. --}}
            <svg class="streaks" viewBox="0 0 200 300" preserveAspectRatio="none" aria-hidden="true">
                <polygon points="72,8 200,22 66,38"/><polygon points="60,66 200,84 52,104"/><polygon points="46,130 200,148 39,166"/><polygon points="33,192 200,212 24,236"/><polygon points="18,258 200,274 12,290"/>
            </svg>
        </div>
    </section>

    {{-- ================= The signed-in person's orders ================= --}}
    @if ($myOrders)
        <section id="my-orders" class="container pb-5" aria-labelledby="my-orders-h">
            <div class="d-flex flex-wrap align-items-end justify-content-between gap-2 mb-3">
                <div>
                    <h2 id="my-orders-h" class="h4 mb-1">{{ __($myOrders['heading']) }}</h2>
                    @if ($myOrders['active'])
                        <p class="text-muted mb-0">{{ __(':count in progress', ['count' => $myOrders['active']]) }}</p>
                    @endif
                </div>
                <a href="{{ $myOrders['all_url'] }}" class="btn btn-outline-secondary btn-sm">{{ __('View all') }}</a>
            </div>
            <div class="my-orders">
                @forelse ($myOrders['items'] as $o)
                    <a href="{{ $o['url'] }}" class="my-order-row">
                        <span class="flex-grow-1 min-w-0">
                            <span class="d-block fw-medium text-truncate">{{ $o['title'] }}</span>
                            <span class="d-block small text-muted text-truncate">{{ $o['number'] }}, {{ $o['when']->translatedFormat('j M, H:i') }}, {{ __('to :address', ['address' => $o['to']]) }}</span>
                        </span>
                        <span class="badge rounded-pill text-bg-{{ $o['badge'] }}">{{ $o['status'] }}</span>
                        <span class="fw-medium text-nowrap d-none d-sm-inline">{{ $cur }}{{ number_format($o['total'], 2) }}</span>
                    </a>
                @empty
                    <div class="text-center text-muted py-4">
                        {{ __('No orders yet.') }}
                        @unless ($isStaff)
                            <a href="{{ route('customer.services') }}">{{ __('Place your first order') }}</a>
                        @endunless
                    </div>
                @endforelse
            </div>
        </section>
    @endif

    {{-- ================= Services ================= --}}
    <div id="services" class="container" style="scroll-margin-top: 100px">
        @include('partials.services-bar')
    </div>

    {{-- ================= Food and shops ================= --}}
    <section class="section">
        <div class="container">
            <h2>{{ __('Hungry, or out of something?') }}</h2>
            <p class="section-lead">{{ __('Choose a restaurant or a shop, fill your cart and we collect it for you.') }}</p>
            <div class="windows">
                <a href="{{ $services['food_order']['href'] }}" class="window window-food">
                    <span class="window-photos">
                        <img src="{{ asset('img/site/fish.webp') }}" alt="{{ __('Grilled fish with vegetables') }}" width="640" height="946" loading="lazy">
                        <img src="{{ asset('img/site/skewers.webp') }}" alt="{{ __('Grilled meat skewers') }}" width="640" height="960" loading="lazy">
                        <img src="{{ asset('img/site/burger.webp') }}" alt="{{ __('Burger with cheese') }}" width="640" height="960" loading="lazy">
                    </span>
                    <h3>{{ __('Restaurants') }}</h3>
                    <p>{{ __('Lunch, dinner and cold juice.') }}</p>
                </a>
                <a href="{{ $services['shopping_order']['href'] }}" class="window window-shop">
                    <span class="window-photos">
                        <img src="{{ asset('img/site/dress-shoes.webp') }}" alt="{{ __('Leather shoes') }}" width="640" height="836" loading="lazy">
                        <img src="{{ asset('img/site/coconut-oil.webp') }}" alt="{{ __('Bottle of coconut oil') }}" width="640" height="850" loading="lazy">
                        <img src="{{ asset('img/site/cream.webp') }}" alt="{{ __('Jar of face cream') }}" width="640" height="960" loading="lazy">
                    </span>
                    <h3>{{ __('Shops') }}</h3>
                    <p>{{ __('Groceries, clothes, shoes and beauty.') }}</p>
                </a>
            </div>
        </div>
    </section>

    {{-- ================= Real products ================= --}}
    @if ($products->isNotEmpty())
        <section class="section">
            <div class="container">
                <h2 class="mb-4">{{ __('Ready to order today') }}</h2>
                <div class="dish-rail">
                    @foreach ($products as $product)
                        <a href="{{ $isStaff ? route('dashboard') : route('customer.merchants.show', $product->merchant_id) }}" class="dish">
                            <span class="dish-photo"><img src="{{ asset('storage/'.$product->image) }}" alt="" loading="lazy"></span>
                            <span class="dish-name">{{ $product->product_name }}</span>
                            <span class="dish-meta">{{ $product->merchant->shop_name }}</span>
                            <span class="dish-price mt-1">{{ $cur }}{{ number_format((float) $product->price, 2) }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ================= How it works ================= --}}
    <section class="section">
        <div class="container">
            <h2 class="mb-4">{{ __('How it works') }}</h2>
            <ol class="steps">
                <li><h3>{{ __('Choose what you need') }}</h3><p>{{ __('Pick food, shopping, a parcel to send, or a ride.') }}</p></li>
                <li><h3>{{ __('Tell us where you are') }}</h3><p>{{ __('Give your address and a phone number. You see the price before you confirm.') }}</p></li>
                <li><h3>{{ __('Follow your driver') }}</h3><p>{{ __('Watch the motorcycle on the map until it reaches you.') }}</p></li>
            </ol>
        </div>
    </section>

    {{-- ================= Pricing (from delivery_fee_rules) ================= --}}
    <section id="pricing" class="section">
        <div class="container">
            <div class="pricing">
                @if ($services->every(fn ($s) => $s['rule'] === null))
                    <div>
                        <h2 class="section-h">{{ __('Delivery pricing') }}</h2>
                        <p class="mb-0 text-muted">{{ __('Prices are being set up. Please check again soon.') }}</p>
                    </div>
                @else
                    <div>
                        <h2 class="section-h">{{ __('Know the price before you order') }}</h2>
                        <p class="section-lead">{{ __('One price covers the first :km km. After that you pay for each extra kilometre.', ['km' => 4]) }}</p>
                        <table class="rates">
                            <caption class="visually-hidden">{{ __('Delivery pricing') }}</caption>
                            <thead class="visually-hidden"><tr><th>{{ __('Service') }}</th><th>{{ __('Price') }}</th></tr></thead>
                            <tbody>
                            @foreach ($services as $service)
                                @continue(! $service['rule'])
                                <tr>
                                    <th scope="row">{{ __($service['title']) }}</th>
                                    <td>{{ $cur }}{{ number_format($service['from'], 2) }} <span class="fw-normal text-muted">+ {{ $cur }}{{ number_format((float) $service['rule']->price_per_km, 2) }}/km</span></td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="calc" data-calc data-currency="{{ $cur }}">
                        <div class="calc-types" role="radiogroup" aria-label="{{ __('Service') }}">
                            @foreach ($services->filter(fn ($s) => $s['rule'])->values() as $i => $service)
                                <div>
                                    <input type="radio" class="btn-check" name="calc" id="calc-{{ $i }}" @checked($i === 0)
                                           data-base="{{ $service['rule']->base_fee }}" data-km="{{ $service['rule']->price_per_km }}" data-min="{{ $service['rule']->min_fee }}">
                                    <label for="calc-{{ $i }}"><i class="bi {{ $service['icon'] }}" aria-hidden="true"></i>{{ __($service['short']) }}</label>
                                </div>
                            @endforeach
                        </div>
                        <div class="calc-row"><label for="calc-km">{{ __('Distance') }}</label><output for="calc-km" data-distance>5 km</output></div>
                        <input id="calc-km" type="range" min="1" max="{{ (int) config('mdms.market.max_delivery_km') }}" value="5">
                        <div class="calc-row"><span>{{ __('Delivery fee') }}</span><output class="calc-price" for="calc-km" data-price aria-live="polite"></output></div>
                    </div>
                @endif
            </div>
        </div>
    </section>

    {{-- ================= Drivers and shops ================= --}}
    <section id="join" class="section">
        <div class="container">
            <div class="join">
                <img src="{{ asset('img/site/rider.webp') }}" alt="{{ __('Smiling OOGGO rider carrying a delivery bag') }}" width="535" height="460" loading="lazy">
                <div class="join-copy">
                    <h2>{{ __('Have a motorcycle? Earn with it.') }}</h2>
                    <ul>
                        <li><i class="bi bi-check-lg" aria-hidden="true"></i>{{ __('Work the hours you choose.') }}</li>
                        <li><i class="bi bi-check-lg" aria-hidden="true"></i>{{ __('See pickup, drop-off and pay before you accept.') }}</li>
                        <li><i class="bi bi-check-lg" aria-hidden="true"></i>{{ __('We check your licence and motorcycle, then you start.') }}</li>
                    </ul>
                    <div class="d-flex flex-wrap align-items-center gap-4">
                        <a href="{{ route('register', ['as' => 'driver']) }}" class="btn btn-mdms btn-lg">{{ __('Register as a driver') }}</a>
                        <a href="{{ route('register', ['as' => 'merchant']) }}" class="join-shop">{{ __('Own a shop or restaurant? Add it here') }}</a>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        // Same rule as the server: the first 4 km are included, then a price per km, never below the minimum.
        (function () {
            var calc = document.querySelector('[data-calc]');
            if (!calc) { return; }
            var range = calc.querySelector('#calc-km');
            function update() {
                var rule = calc.querySelector('[name="calc"]:checked').dataset;
                var fee = Math.max(Number(rule.min), Number(rule.base) + Number(rule.km) * Math.max(0, range.value - 4));
                range.style.setProperty('--filled', (range.value - range.min) / (range.max - range.min) * 100 + '%');
                calc.querySelector('[data-distance]').textContent = range.value + ' km';
                calc.querySelector('[data-price]').textContent = calc.dataset.currency + fee.toFixed(2);
            }
            calc.addEventListener('input', update);
            update();
        })();
    </script>
@endpush
