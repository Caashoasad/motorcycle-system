<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#FFFFFF">
    <title>@yield('title') | {{ config('mdms.brand.name') }}</title>
    @include('partials.head-assets')
    <link href="{{ asset('css/brand.css') }}" rel="stylesheet">
    <link href="{{ asset('css/site.css') }}" rel="stylesheet">
</head>
<body>
<div class="auth-shell">
    <main class="auth-main">
        <div class="auth-top">
            @include('partials.brand', ['href' => route('home')])
            @include('partials.locale-switch', ['short' => true])
        </div>

        <div class="auth-body @yield('width')">
            @if (session('status'))
                <div class="alert alert-success d-flex align-items-center gap-2" role="status">
                    <i class="bi bi-check-circle-fill"></i> {{ session('status') }}
                </div>
            @endif

            @yield('content')
        </div>
    </main>

    <aside class="auth-aside">
        <div class="auth-photo">
            <img src="{{ asset('img/site/rider.webp') }}" alt="{{ __('Smiling OOGGO rider carrying a delivery bag') }}" width="535" height="460">
            <svg class="streaks" viewBox="0 0 200 300" preserveAspectRatio="none" aria-hidden="true">
                <polygon points="60,22 196,8 190,38"/><polygon points="0,86 184,66 176,104"/><polygon points="36,150 170,130 162,166"/><polygon points="0,214 156,192 146,236"/><polygon points="50,276 140,258 132,290"/>
            </svg>
        </div>
        <div>
            <h2>{{ __('We bring :city to your door.', ['city' => config('mdms.market.city')]) }}</h2>
            <p>{{ __('One account to order, send a parcel and follow your driver.') }}</p>
        </div>
    </aside>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>
