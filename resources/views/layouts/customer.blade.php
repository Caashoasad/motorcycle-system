<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#14213D">
    <title>@yield('title', 'Home') · {{ config('mdms.brand.name') }}</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('img/logo-white.jpeg') }}">

    {{-- Apply the saved theme before first paint (no light flash in dark mode). --}}
    <script>
        (function () {
            var t = localStorage.getItem('mdms-theme') ||
                (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            document.documentElement.setAttribute('data-bs-theme', t);
        })();
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/mdms.css') }}" rel="stylesheet">
    <link href="{{ asset('css/dashboard.css') }}" rel="stylesheet">
    <link href="{{ asset('css/customer.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body class="dash-body store-body">
@php
    $authUser = auth()->user();
    $cartCount = app(\App\Services\Ordering\Cart::class)->count();
    $unread = $authUser->appNotifications()->unread()->count();
    $latestNotifications = $authUser->appNotifications()->latest('created_at')->limit(5)->get();
    $initials = collect(preg_split('/\s+/', trim($authUser->full_name)))->filter()->take(2)
        ->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
    $nav = [
        ['customer.dashboard', 'customer.dashboard', 'bi-house', 'Home'],
        ['customer.services', 'customer.services|customer.merchants.*|customer.request.*', 'bi-grid', 'Services'],
        ['customer.orders.index', 'customer.orders.*', 'bi-receipt', 'My orders'],
    ];
    $isOn = fn (string $patterns) => request()->routeIs(...explode('|', $patterns));
@endphp

<a href="#main" class="visually-hidden-focusable store-skip">Skip to content</a>

{{-- ================= Header ================= --}}
<header class="store-header">
    <div class="container-xl d-flex align-items-center gap-3">
        <a href="{{ route('customer.dashboard') }}" class="store-brand" aria-label="{{ config('mdms.brand.name') }} home">
            <img src="{{ asset('img/logo-white.jpeg') }}" alt="" width="38" height="38">
            <span class="d-none d-sm-inline">{{ config('mdms.brand.name') }}<span class="accent">.</span></span>
        </a>

        <nav class="store-nav d-none d-lg-flex" aria-label="Main">
            @foreach ($nav as [$route, $patterns, $icon, $label])
                <a href="{{ route($route) }}" class="{{ $isOn($patterns) ? 'active' : '' }}"
                   @if ($isOn($patterns)) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>

        <form method="GET" action="{{ route('customer.services') }}" role="search" class="store-search d-none d-md-block">
            <i class="bi bi-search" aria-hidden="true"></i>
            <label for="store-q" class="visually-hidden">Search food, shops and services</label>
            <input id="store-q" type="search" name="q" value="{{ request()->routeIs('customer.services') ? request('q') : '' }}"
                   placeholder="Search food, shops, services…" autocomplete="off">
        </form>

        <div class="ms-auto d-flex align-items-center gap-1">
            <a href="{{ route('customer.checkout') }}" class="store-icon position-relative"
               aria-label="Cart{{ $cartCount ? ", {$cartCount} item".($cartCount === 1 ? '' : 's') : ', empty' }}">
                <i class="bi bi-bag"></i>
                @if ($cartCount)<span class="store-badge">{{ $cartCount }}</span>@endif
            </a>

            <div class="dropdown">
                <button class="store-icon position-relative" type="button" data-bs-toggle="dropdown" aria-expanded="false"
                        aria-label="Notifications{{ $unread ? ", {$unread} unread" : '' }}">
                    <i class="bi bi-bell"></i>
                    @if ($unread)<span class="store-badge">{{ $unread > 9 ? '9+' : $unread }}</span>@endif
                </button>
                <div class="dropdown-menu dropdown-menu-end shadow notif-menu">
                    <div class="px-3 py-2 fw-semibold border-bottom">Notifications</div>
                    @forelse ($latestNotifications as $n)
                        <div class="px-3 py-2 border-bottom small {{ $n->is_read ? '' : 'notif-unread' }}">
                            <div class="fw-semibold">{{ $n->title }}</div>
                            <div class="text-body-secondary">{{ \Illuminate\Support\Str::limit($n->message, 90) }}</div>
                            <div class="text-body-tertiary mt-1">{{ $n->created_at?->diffForHumans() }}</div>
                        </div>
                    @empty
                        <div class="px-3 py-4 text-center text-body-secondary small">
                            <i class="bi bi-bell-slash d-block fs-4 mb-1"></i>You're all caught up.
                        </div>
                    @endforelse
                    <a href="{{ route('notifications.index') }}" class="d-block text-center small fw-semibold py-2">View all notifications</a>
                </div>
            </div>

            <button class="store-icon d-none d-sm-grid" type="button" id="themeToggle" aria-label="Switch to dark mode">
                <i class="bi bi-moon"></i>
            </button>

            <div class="dropdown">
                <button class="store-account" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Account menu">
                    <span class="store-avatar">
                        @if ($authUser->profile_image)
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($authUser->profile_image) }}" alt="">
                        @else
                            {{ $initials }}
                        @endif
                    </span>
                    <i class="bi bi-chevron-down small d-none d-sm-inline"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow store-account-menu">
                    <li class="px-3 pt-2 pb-2">
                        <div class="fw-semibold text-truncate">{{ $authUser->full_name }}</div>
                        <div class="small text-body-secondary text-truncate">{{ $authUser->email ?? $authUser->phone }}</div>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="{{ route('customer.orders.index') }}"><i class="bi bi-receipt me-2"></i>My orders</a></li>
                    <li><a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="bi bi-person me-2"></i>Profile &amp; password</a></li>
                    <li><a class="dropdown-item" href="{{ route('customer.addresses.index') }}"><i class="bi bi-geo-alt me-2"></i>Saved addresses</a></li>
                    <li><a class="dropdown-item" href="{{ route('notifications.index') }}"><i class="bi bi-bell me-2"></i>Notifications</a></li>
                    <li><a class="dropdown-item" href="{{ route('support.index') }}"><i class="bi bi-headset me-2"></i>Help &amp; support</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Sign out</button>
                        </form>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</header>

{{-- ================= Content ================= --}}
<main id="main" class="store-main">
    <div class="container-xl">
        @hasSection('breadcrumb')
            <nav aria-label="breadcrumb" class="mb-3">
                <ol class="breadcrumb store-crumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('customer.dashboard') }}"><i class="bi bi-house"></i><span class="visually-hidden">Home</span></a></li>
                    @yield('breadcrumb')
                </ol>
            </nav>
        @endif

        @if (session('status'))
            <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2" role="status">
                <i class="bi bi-check-circle-fill"></i> {{ session('status') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

            @if ($errors->has('workflow'))
                <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
                    <i class="bi bi-exclamation-octagon-fill"></i> {{ $errors->first('workflow') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @yield('content')
    </div>
</main>

{{-- ================= Footer ================= --}}
<footer class="store-footer">
    <div class="container-xl">
        <div class="row g-4">
            <div class="col-lg-5">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <img src="{{ asset('img/logo-white.jpeg') }}" alt="" width="32" height="32" class="rounded-2">
                    <span class="fw-bold text-white">{{ config('mdms.brand.name') }} Delivery</span>
                </div>
                <p class="mb-0 small">Food, shopping, parcels and rides, delivered by motorcycle across {{ config('mdms.market.city') }}.</p>
            </div>
            <div class="col-6 col-lg-3">
                <div class="store-footer-title">Order</div>
                <ul class="list-unstyled small mb-0 d-grid gap-1">
                    <li><a href="{{ route('customer.services', ['type' => 'restaurant']) }}">Restaurants</a></li>
                    <li><a href="{{ route('customer.services', ['type' => 'shop']) }}">Shops</a></li>
                    <li><a href="{{ route('customer.request.create', ['type' => 'parcel_delivery']) }}">Send a parcel</a></li>
                    <li><a href="{{ route('customer.request.create', ['type' => 'personal_pickup']) }}">Personal pickup</a></li>
                </ul>
            </div>
            <div class="col-6 col-lg-4">
                <div class="store-footer-title">Account</div>
                <ul class="list-unstyled small mb-0 d-grid gap-1">
                    <li><a href="{{ route('customer.orders.index') }}">My orders</a></li>
                    <li><a href="{{ route('customer.addresses.index') }}">Saved addresses</a></li>
                    <li><a href="{{ route('support.index') }}">Help &amp; support</a></li>
                </ul>
            </div>
        </div>
        <div class="store-footer-bottom">
            © {{ date('Y') }} {{ config('mdms.brand.name') }} · {{ config('mdms.market.city') }}, {{ config('mdms.market.region') }}
        </div>
    </div>
</footer>

{{-- ================= Mobile tab bar ================= --}}
<nav class="store-tabbar d-lg-none" aria-label="Main">
    @foreach ($nav as [$route, $patterns, $icon, $label])
        <a href="{{ route($route) }}" class="{{ $isOn($patterns) ? 'active' : '' }}" @if ($isOn($patterns)) aria-current="page" @endif>
            <i class="bi {{ $icon }}{{ $isOn($patterns) && $icon !== 'bi-receipt' ? '-fill' : '' }}"></i><span>{{ $label === 'My orders' ? 'Orders' : $label }}</span>
        </a>
    @endforeach
    <a href="{{ route('customer.checkout') }}" class="{{ request()->routeIs('customer.checkout') ? 'active' : '' }}">
        <span class="position-relative"><i class="bi bi-bag{{ request()->routeIs('customer.checkout') ? '-fill' : '' }}"></i>
            @if ($cartCount)<span class="store-badge">{{ $cartCount }}</span>@endif</span><span>Cart</span>
    </a>
    <a href="{{ route('profile.edit') }}" class="{{ request()->routeIs('profile.*', 'customer.profile*', 'customer.addresses.*', 'support.*', 'notifications.*') ? 'active' : '' }}">
        <i class="bi bi-person{{ request()->routeIs('profile.*', 'customer.profile*', 'customer.addresses.*', 'support.*', 'notifications.*') ? '-fill' : '' }}"></i><span>Account</span>
    </a>
</nav>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    (function () {
        document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) { new bootstrap.Tooltip(el); });

        var root = document.documentElement;
        var btn = document.getElementById('themeToggle');
        function paint() {
            var dark = root.getAttribute('data-bs-theme') === 'dark';
            btn.querySelector('i').className = dark ? 'bi bi-sun' : 'bi bi-moon';
            btn.setAttribute('aria-label', dark ? 'Switch to light mode' : 'Switch to dark mode');
        }
        btn.addEventListener('click', function () {
            var next = root.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
            root.setAttribute('data-bs-theme', next);
            localStorage.setItem('mdms-theme', next);
            paint();
            document.dispatchEvent(new CustomEvent('mdms:themechange', { detail: next }));
        });
        paint();
    })();
</script>
@stack('scripts')
</body>
</html>
