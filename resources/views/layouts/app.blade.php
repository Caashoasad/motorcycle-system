<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#14213D">
    <title>@yield('title', config('mdms.brand.name')) · {{ config('mdms.brand.name') }}</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('img/logo-white.jpeg') }}">
    <link rel="apple-touch-icon" href="{{ asset('img/logo-white.jpeg') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/mdms.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body class="d-flex flex-column min-vh-100">

<nav class="navbar navbar-expand-lg mdms-navbar sticky-top">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center" href="{{ route('home') }}">
            <img src="{{ asset('img/logo-white.jpeg') }}" alt="{{ config('mdms.brand.name') }} logo" class="brand-logo" width="44" height="44">
            MD<span class="brand-accent">MS</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="{{ route('home') }}#services">Services</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="{{ route('home') }}#pricing">Pricing</a>
                </li>
                @auth
                    @php
                        $navUser = auth()->user();
                        $ordersUrl = match ($navUser->role) {
                            \App\Enums\UserRole::Customer => route('customer.orders.index'),
                            \App\Enums\UserRole::Merchant => route('merchant.orders.index'),
                            \App\Enums\UserRole::Driver => route('driver.deliveries.index'),
                            \App\Enums\UserRole::Admin => route('admin.orders.index'),
                        };
                    @endphp
                    <li class="nav-item">
                        <a class="nav-link" href="{{ $ordersUrl }}"><i class="bi bi-receipt me-1"></i> {{ $navUser->role === \App\Enums\UserRole::Driver ? 'My deliveries' : 'My orders' }}</a>
                    </li>
                    <li class="nav-item dropdown ms-lg-2">
                        <button class="btn btn-mdms btn-sm px-3 dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-person-circle me-1"></i> {{ \Illuminate\Support\Str::before(trim($navUser->full_name), ' ') ?: $navUser->full_name }}
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li class="px-3 py-1 small text-muted">{{ $navUser->email ?? $navUser->phone }}</li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="{{ route('dashboard') }}"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a></li>
                            <li><a class="dropdown-item" href="{{ $ordersUrl }}"><i class="bi bi-receipt me-2"></i>{{ $navUser->role === \App\Enums\UserRole::Driver ? 'My deliveries' : 'My orders' }}</a></li>
                            <li><a class="dropdown-item" href="{{ route('notifications.index') }}"><i class="bi bi-bell me-2"></i>Notifications</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Sign out</button>
                                </form>
                            </li>
                        </ul>
                    </li>
                @else
                    <li class="nav-item ms-lg-2">
                        <a class="nav-link" href="{{ route('login') }}"><i class="bi bi-box-arrow-in-right me-1"></i> Sign in</a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-mdms btn-sm px-3" href="{{ route('register') }}">Get started</a>
                    </li>
                @endauth
            </ul>
        </div>
    </div>
</nav>

<main class="flex-grow-1">
    @yield('content')
</main>

<footer class="mdms-footer py-4 mt-5">
    <div class="container d-flex flex-column flex-md-row justify-content-between gap-2">
        <span><strong>{{ config('mdms.brand.name') }}</strong> · Motorcycle Delivery Management System</span>
        <span>{{ config('mdms.market.city') }}, {{ config('mdms.market.region') }}, {{ config('mdms.market.country') }}</span>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>
