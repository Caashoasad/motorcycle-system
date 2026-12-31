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
    <aside class="auth-aside d-none d-lg-flex">
        <a href="{{ route('home') }}" class="auth-brand">
            <img src="{{ asset('img/logo-white.jpeg') }}" alt="" class="brand-logo" width="44" height="44">
            <span>MD<span class="text-mdms-orange">MS</span></span>
        </a>

        <div class="auth-aside-content">
            <div class="auth-aside-photo">
                <img src="{{ asset('img/driver.jpeg') }}" alt="Smiling delivery rider giving a thumbs up" width="535" height="460">
                <div class="auth-photo-badge">
                    <span class="auth-photo-icon"><i class="bi bi-lightning-charge-fill"></i></span>
                    <span>
                        <strong>Made for your city</strong>
                        <small>Food, parcels &amp; everyday errands</small>
                    </span>
                </div>
            </div>
            <div class="auth-aside-copy">
                <span class="auth-aside-kicker">YOUR CITY, ON THE MOVE</span>
                <h2 class="text-white mb-2">Good things are <span class="text-mdms-orange">closer</span> than you think.</h2>
                <p class="text-white-50 mb-0">Order from local shops, send a parcel or find your next delivery gig — all in one place.</p>
            </div>
        </div>

        <div class="auth-aside-footer">
            <i class="bi bi-shield-check"></i>
            <span>One account for customers, drivers &amp; merchants</span>
        </div>
    </aside>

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
