{{-- Must not touch the database, session or auth: those may be what failed. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#0E1F40">
    <title>@yield('title') | {{ config('mdms.brand.name') }}</title>
    @include('partials.head-assets')
    <link href="{{ asset('css/brand.css') }}" rel="stylesheet">
</head>
<body class="error-page">
<main class="error-card">
    @include('partials.brand', ['href' => url('/')])
    <i class="bi @yield('icon') error-ico" aria-hidden="true"></i>
    <p class="error-code">@yield('code')</p>
    <h1 class="h3 mb-2">@yield('title')</h1>
    <p class="text-muted mb-4">@yield('message')</p>
    <div class="d-flex flex-wrap justify-content-center gap-2">
        @hasSection('action')
            @yield('action')
        @else
            <a href="{{ url('/') }}" class="btn btn-mdms px-4"><i class="bi bi-house me-1" aria-hidden="true"></i>{{ __('Go to home page') }}</a>
        @endif
    </div>
</main>
</body>
</html>
