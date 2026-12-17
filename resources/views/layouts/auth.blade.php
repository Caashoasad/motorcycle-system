<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#14213D">
    <title>@yield('title') · {{ config('mdms.brand.name') }}</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('img/logo-white.jpeg') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/mdms.css') }}" rel="stylesheet">
</head>
<body>
<div class="auth-shell">
    {{-- Brand panel (hidden on small screens) --}}
    <aside class="auth-aside d-none d-lg-flex">
        <a href="{{ route('home') }}" class="auth-brand">
            <img src="{{ asset('img/logo-white.jpeg') }}" alt="" class="brand-logo" width="44" height="44">
            <span>MD<span class="text-mdms-orange">MS</span></span>
        </a>
        <div class="auth-aside-photo">
            <img src="{{ asset('img/driver.jpeg') }}" alt="Smiling delivery rider giving a thumbs up" width="535" height="460">
        </div>
        <div>
            <h2 class="text-white mb-2">Delivery across <span class="text-mdms-orange">{{ config('mdms.market.city') }}</span>, by motorcycle.</h2>
            <p class="text-white-50 mb-0">Food, shopping, parcels and pickups. One account for customers, drivers and merchants.</p>
        </div>
    </aside>

    {{-- Form panel --}}
    <main class="auth-main">
        <div class="auth-card">
            <a href="{{ route('home') }}" class="auth-brand auth-brand-dark d-lg-none mb-4">
                <img src="{{ asset('img/logo-white.jpeg') }}" alt="" class="brand-logo" width="40" height="40">
                <span>MD<span class="text-mdms-orange">MS</span></span>
            </a>

            @if (session('status'))
                <div class="alert alert-success d-flex align-items-center gap-2" role="status">
                    <i class="bi bi-check-circle-fill"></i> {{ session('status') }}
                </div>
            @endif

            @yield('content')
        </div>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>
