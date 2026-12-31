<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#14213D">
    <title>@yield('title', 'Dashboard') · {{ config('mdms.brand.name') }}</title>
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
    @stack('styles')
</head>
<body class="dash-body">
@php
    $authUser = auth()->user();
    $sections = \App\Support\Navigation::for($authUser->role);
    $unread = $authUser->appNotifications()->unread()->count();
    $latestNotifications = $authUser->appNotifications()->latest('created_at')->limit(5)->get();
    $initials = collect(preg_split('/\s+/', trim($authUser->full_name)))->filter()->take(2)
        ->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
@endphp

<div class="dash-shell">
    {{-- ================= Sidebar ================= --}}
    <aside class="dash-sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="dashSidebar" aria-label="Main menu">
        <div class="sb-brand">
            <img src="{{ asset('img/logo-white.jpeg') }}" alt="" class="sb-logo" width="40" height="40">
            <div class="lh-sm min-w-0">
                <div class="sb-brand-name text-truncate">{{ config('mdms.brand.name') }} Delivery</div>
                <div class="sb-brand-sub text-truncate">Courier &amp; Last-Mile Management</div>
            </div>
            <button type="button" class="btn-close ms-auto d-lg-none" data-bs-dismiss="offcanvas"
                    data-bs-target="#dashSidebar" aria-label="Close menu"></button>
        </div>

        <nav class="sb-nav">
            @foreach ($sections as $section)
                @if ($section['title'])
                    <div class="sb-section">{{ $section['title'] }}</div>
                @endif
                @foreach ($section['items'] as $item)
                    @if ($item['route'])
                        @php($isActive = \App\Support\Navigation::isActive($item))
                        <a href="{{ route($item['route'], $item['params']) }}" class="sb-link {{ $isActive ? 'active' : '' }}"
                           @if ($isActive) aria-current="page" @endif>
                            <i class="bi {{ $item['icon'] }}"></i><span>{{ $item['label'] }}</span>
                            @if ($item['route'] === 'customer.checkout' && ($cartCount = app(\App\Services\Ordering\Cart::class)->count()))
                                <span class="sb-pill sb-pill-count">{{ $cartCount }}</span>
                            @endif
                            @if ($item['route'] === 'admin.support.index' && ($openTickets = \App\Models\SupportMessage::where('status', \App\Enums\SupportStatus::Open)->count()))
                                <span class="sb-pill sb-pill-count" aria-label="{{ $openTickets }} open">{{ $openTickets }}</span>
                            @endif
                        </a>
                    @else
                        <span class="sb-link disabled" aria-disabled="true"
                              data-bs-toggle="tooltip" data-bs-placement="right" title="Arrives in Phase {{ $item['phase'] }}">
                            <i class="bi {{ $item['icon'] }}"></i><span>{{ $item['label'] }}</span>
                            <span class="sb-pill">Soon</span>
                        </span>
                    @endif
                @endforeach
            @endforeach
        </nav>

        <div class="sb-user dropup">
            <button class="sb-user-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <span class="sb-avatar">
                    @if ($authUser->profile_image)
                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($authUser->profile_image) }}" alt="">
                    @else
                        {{ $initials }}
                    @endif
                </span>
                <span class="lh-sm text-start min-w-0">
                    <span class="d-block fw-semibold text-truncate">{{ $authUser->full_name }}</span>
                    <span class="d-block sb-user-role">{{ $authUser->role->label() }}</span>
                </span>
                <i class="bi bi-chevron-expand ms-auto"></i>
            </button>
            <ul class="dropdown-menu shadow-sm w-100">
                <li class="px-3 py-2 small text-body-secondary">{{ $authUser->phone }}</li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="{{ route('home') }}"><i class="bi bi-globe2 me-2"></i>Public site</a></li>
                <li>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Sign out</button>
                    </form>
                </li>
            </ul>
        </div>
    </aside>

    {{-- ================= Main ================= --}}
    <div class="dash-main">
        <header class="dash-topbar">
            <button class="icon-btn d-lg-none" type="button" data-bs-toggle="offcanvas"
                    data-bs-target="#dashSidebar" aria-controls="dashSidebar" aria-label="Open menu">
                <i class="bi bi-layout-sidebar"></i>
            </button>
            <nav aria-label="breadcrumb" class="d-flex align-items-center gap-2">
                <i class="bi bi-layout-sidebar text-body-secondary d-none d-lg-inline"></i>
                <ol class="breadcrumb mb-0">
                    @hasSection('breadcrumb')
                        @yield('breadcrumb')
                    @else
                        <li class="breadcrumb-item active" aria-current="page">@yield('title', 'Dashboard')</li>
                    @endif
                </ol>
            </nav>

            <div class="ms-auto d-flex align-items-center gap-1">
                {{-- Notifications (from the notifications table) --}}
                <div class="dropdown">
                    <button class="icon-btn position-relative" type="button" data-bs-toggle="dropdown" aria-expanded="false"
                            aria-label="Notifications{{ $unread ? ", {$unread} unread" : '' }}">
                        <i class="bi bi-bell"></i>
                        @if ($unread)
                            <span class="notif-dot">{{ $unread > 9 ? '9+' : $unread }}</span>
                        @endif
                    </button>
                    <div class="dropdown-menu dropdown-menu-end shadow-sm notif-menu">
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

                <button class="icon-btn" type="button" id="themeToggle" aria-label="Switch to dark mode">
                    <i class="bi bi-moon"></i>
                </button>
            </div>
        </header>

        <main class="dash-content">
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
        </main>
    </div>
</div>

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
