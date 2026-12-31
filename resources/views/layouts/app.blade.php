<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#FFFFFF">
    <meta name="description" content="{{ __('Order food and shopping, send a parcel or book a ride in :city. Delivered by motorcycle.', ['city' => config('mdms.market.city')]) }}">
    <title>@yield('title', config('mdms.brand.name')) | {{ config('mdms.brand.name') }}</title>
    @include('partials.head-assets')
    <link href="{{ asset('css/brand.css') }}" rel="stylesheet">
    <link href="{{ asset('css/site.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body class="d-flex flex-column min-vh-100">

<header class="site-header">
    <nav class="navbar navbar-expand-lg" aria-label="{{ __('Main') }}">
        <div class="container">
            @include('partials.brand', ['href' => route('home')])
            <div class="d-flex align-items-center gap-2 ms-auto d-lg-none">
                @include('partials.locale-switch', ['short' => true])
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                        aria-controls="mainNav" aria-expanded="false" aria-label="{{ __('Menu') }}">
                    <i class="bi bi-list fs-2"></i>
                </button>
            </div>
            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav ms-lg-5 me-auto gap-lg-3">
                    <li class="nav-item"><a class="nav-link" href="{{ route('home') }}#services">{{ __('Services') }}</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('home') }}#pricing">{{ __('Pricing') }}</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('home') }}#join">{{ __('Work with us') }}</a></li>
                </ul>
                <div class="d-flex flex-wrap align-items-center gap-2 gap-lg-3">
                    <div class="d-none d-lg-block">@include('partials.locale-switch', ['short' => true])</div>
                    @auth
                        @php
                            $navUser = auth()->user();
                            $isDriver = $navUser->role === \App\Enums\UserRole::Driver;
                            $ordersUrl = match ($navUser->role) {
                                \App\Enums\UserRole::Customer => route('customer.orders.index'),
                                \App\Enums\UserRole::Merchant => route('merchant.orders.index'),
                                \App\Enums\UserRole::Driver => route('driver.deliveries.index'),
                                \App\Enums\UserRole::Admin => route('admin.orders.index'),
                            };
                        @endphp
                        <a class="nav-link" href="{{ $ordersUrl }}">{{ $isDriver ? __('My deliveries') : __('My orders') }}</a>
                        <div class="dropdown">
                            <button class="btn btn-navy dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                {{ \Illuminate\Support\Str::before(trim($navUser->full_name), ' ') ?: $navUser->full_name }}
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                <li class="px-3 py-1 small text-muted">{{ $navUser->email ?? $navUser->phone }}</li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="{{ route('dashboard') }}">{{ $navUser->role === \App\Enums\UserRole::Customer ? __('Order now') : __('Dashboard') }}</a></li>
                                <li><a class="dropdown-item" href="{{ route('notifications.index') }}">{{ __('Notifications') }}</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit" class="dropdown-item text-danger">{{ __('Sign out') }}</button>
                                    </form>
                                </li>
                            </ul>
                        </div>
                    @else
                        <a class="nav-link px-2" href="{{ route('login') }}">{{ __('Sign in') }}</a>
                        <a class="btn btn-navy" href="{{ route('register') }}">{{ __('Create account') }}</a>
                    @endauth
                </div>
            </div>
        </div>
    </nav>
</header>

<main class="flex-grow-1">
    @yield('content')
</main>

<footer class="site-footer">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-4">
            <div>
                @include('partials.brand', ['href' => route('home'), 'light' => true])
                <p class="mt-3 mb-0">{{ config('mdms.market.city') }}, {{ config('mdms.market.region') }}, {{ __(config('mdms.market.country')) }}</p>
            </div>
            <nav class="d-flex flex-wrap gap-4" aria-label="{{ __('Footer') }}">
                <a href="{{ route('home') }}#services">{{ __('Services') }}</a>
                <a href="{{ route('home') }}#pricing">{{ __('Pricing') }}</a>
                <a href="{{ route('register', ['as' => 'driver']) }}">{{ __('Become a driver') }}</a>
                <a href="{{ route('register', ['as' => 'merchant']) }}">{{ __('Add your shop') }}</a>
            </nav>
            @include('partials.locale-switch')
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>
