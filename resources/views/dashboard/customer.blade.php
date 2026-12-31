@extends('layouts.customer')

@section('title', __('Home'))

@php
    $cur = config('mdms.currency.symbol');
    $firstName = \Illuminate\Support\Str::before(trim($user->full_name), ' ') ?: $user->full_name;
    $hour = (int) now()->format('G');
    $greeting = $hour < 12 ? __('Good morning, :name', ['name' => $firstName]) : ($hour < 17 ? __('Good afternoon, :name', ['name' => $firstName]) : __('Good evening, :name', ['name' => $firstName]));
@endphp

@section('content')
    {{-- ================= Welcome and search ================= --}}
    <section class="welcome">
        <div class="welcome-copy">
            <p class="welcome-hello"><i class="bi {{ $hour < 17 ? 'bi-sun' : 'bi-moon-stars' }}" aria-hidden="true"></i>{{ $greeting }}</p>
            <h1>{{ __('What can we bring you today?') }}</h1>
            <form method="GET" action="{{ route('customer.services') }}" role="search" class="search">
                <label for="hero-q"><i class="bi bi-search" aria-hidden="true"></i><span class="visually-hidden">{{ __('Search food, shops and products') }}</span></label>
                <input id="hero-q" type="search" name="q" placeholder="{{ __('Search food or shops') }}" autocomplete="off">
                <button class="btn btn-mdms px-4" type="submit"><i class="bi bi-search me-1" aria-hidden="true"></i> {{ __('Search') }}</button>
            </form>
            <p class="welcome-address">
                <i class="bi bi-geo-alt-fill" aria-hidden="true"></i>
                @if ($defaultAddress)
                    {{ __('Delivering to') }} <strong>{{ $defaultAddress->address_name ?? __('your saved address') }}</strong>.
                    <a href="{{ route('customer.addresses.index') }}">{{ __('Change') }}</a>
                @else
                    {{ __('You give your address and phone at checkout.') }}
                @endif
            </p>
        </div>
        <div class="welcome-photo">
            <img src="{{ asset('img/site/hero-rider.webp') }}" alt="" width="1344" height="756">
            <svg class="streaks" viewBox="0 0 200 300" preserveAspectRatio="none" aria-hidden="true">
                <polygon points="72,8 200,22 66,38"/><polygon points="60,66 200,84 52,104"/><polygon points="46,130 200,148 39,166"/><polygon points="33,192 200,212 24,236"/><polygon points="18,258 200,274 12,290"/>
            </svg>
        </div>
    </section>

    @include('partials.services-bar')

    {{-- ================= Open orders ================= --}}
    @if ($activeOrders->isNotEmpty())
        <section aria-labelledby="active-h">
            <div class="section-head"><h2 id="active-h"><i class="bi bi-scooter" aria-hidden="true"></i>{{ __('Your open orders') }}</h2></div>
            @foreach ($activeOrders as $o)
                <a href="{{ route('customer.orders.show', $o) }}" class="open-order">
                    <div class="d-flex align-items-start gap-3 mb-3">
                        <span class="kpi-ico"><i class="bi {{ $o->order_type->icon() }}" aria-hidden="true"></i></span>
                        <div class="flex-grow-1 min-w-0">
                            <div class="fw-semibold text-truncate">{{ $o->merchant?->shop_name ?? $o->order_type->label() }}</div>
                            <div class="small text-body-secondary text-truncate">{{ __('to :address', ['address' => $o->delivery_address]) }}</div>
                        </div>
                        @include('partials.status-badge', ['status' => $o->status])
                    </div>
                    @include('customer.partials.journey', ['order' => $o])
                </a>
            @endforeach
        </section>
    @endif

    {{-- ================= Restaurants and shops ================= --}}
    <section aria-labelledby="shops-h">
        <div class="section-head">
            <h2 id="shops-h"><i class="bi bi-shop" aria-hidden="true"></i>{{ __('Restaurants and shops') }}</h2>
            @if ($merchants->isNotEmpty())
                <a href="{{ route('customer.services') }}">{{ __('View all') }}</a>
            @endif
        </div>
        @if ($merchants->isEmpty())
            @include('customer.partials.no-shops')
        @else
            <div class="shops">
                @foreach ($merchants as $m)
                    @include('customer.partials.shop-card', ['merchant' => $m])
                @endforeach
            </div>
        @endif
    </section>

    {{-- ================= First-time customers ================= --}}
    @if ($user->orders_count === 0)
        <section aria-labelledby="how-h">
            <div class="section-head"><h2 id="how-h"><i class="bi bi-lightbulb" aria-hidden="true"></i>{{ __('How ordering works') }}</h2></div>
            <ol class="how-steps">
                <li><span class="kpi-ico"><i class="bi bi-grid" aria-hidden="true"></i></span>{{ __('Pick food, shopping, a parcel to send, or a ride.') }}</li>
                <li><span class="kpi-ico"><i class="bi bi-geo-alt" aria-hidden="true"></i></span>{{ __('Give your address and a phone number. You see the price before you confirm.') }}</li>
                <li><span class="kpi-ico"><i class="bi bi-scooter" aria-hidden="true"></i></span>{{ __('Watch the motorcycle on the map until it reaches you.') }}</li>
            </ol>
        </section>
    @endif

    {{-- ================= Recent orders and account ================= --}}
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="section-head">
                <h2><i class="bi bi-clock-history" aria-hidden="true"></i>{{ __('Recent orders') }}</h2>
                @if ($recentOrders->isNotEmpty())
                    <a href="{{ route('customer.orders.index') }}">{{ __('View all') }}</a>
                @endif
            </div>
            <div class="d-card">
                @forelse ($recentOrders as $o)
                    <a href="{{ route('customer.orders.show', $o) }}" class="list-row text-decoration-none text-reset">
                        <span class="kpi-ico"><i class="bi {{ $o->order_type->icon() }}" aria-hidden="true"></i></span>
                        <div class="flex-grow-1 min-w-0">
                            <div class="fw-medium text-truncate">{{ $o->merchant?->shop_name ?? $o->order_type->label() }}</div>
                            <div class="small text-body-secondary">{{ $o->created_at->translatedFormat('j M, H:i') }}</div>
                        </div>
                        @include('partials.status-badge', ['status' => $o->status])
                        <span class="price small text-nowrap">{{ $cur }}{{ number_format((float) $o->total_amount, 2) }}</span>
                    </a>
                @empty
                    <div class="empty-state"><i class="bi bi-receipt" aria-hidden="true"></i>{{ __('No orders yet.') }} <a href="{{ route('customer.services') }}">{{ __('Place your first order') }}</a></div>
                @endforelse
            </div>
        </div>
        <div class="col-lg-4">
            <div class="section-head"><h2><i class="bi bi-person-circle" aria-hidden="true"></i>{{ __('Your account') }}</h2></div>
            <div class="d-card">
                @foreach ([
                    ['bi-person', __('Profile and password'), route('profile.edit')],
                    ['bi-geo-alt', __('Saved addresses').' ('.$user->addresses_count.')', route('customer.addresses.index')],
                    ['bi-headset', __('Help'), route('support.index')],
                ] as [$icon, $label, $href])
                    <a href="{{ $href }}" class="list-row text-decoration-none text-reset"><i class="bi {{ $icon }} fs-5 text-mdms-orange" aria-hidden="true"></i>{{ $label }}</a>
                @endforeach
                @if ($deliveredCount)
                    <p class="small text-body-secondary px-4 py-3 mb-0 border-top"><i class="bi bi-check2-all me-1 text-mdms-orange" aria-hidden="true"></i>{{ trans_choice(':count order delivered, :total in total.|:count orders delivered, :total in total.', $deliveredCount, ['total' => $cur.number_format($totalSpent, 2)]) }}</p>
                @endif
            </div>
        </div>
    </div>
@endsection
