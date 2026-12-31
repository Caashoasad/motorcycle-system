{{-- Must not touch the database, session or auth: those may be what failed. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#14213D">
    <title>@yield('title') · {{ config('mdms.brand.name') }}</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('img/logo-white.jpeg') }}">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('css/mdms.css') }}" rel="stylesheet">
</head>
<body class="error-page">
<main class="error-card">
    <a href="{{ url('/') }}"><img src="{{ asset('img/logo-white.jpeg') }}" alt="{{ config('mdms.brand.name') }} home" class="brand-logo" width="44" height="44"></a>
    <p class="error-code">@yield('code')</p>
    <h1 class="h3 mb-2">@yield('title')</h1>
    <p class="text-muted mb-4">@yield('message')</p>
    <div class="d-flex flex-wrap justify-content-center gap-2">
        @hasSection('action')
            @yield('action')
        @else
            <a href="{{ url('/') }}" class="btn btn-mdms px-4">Go to home page</a>
        @endif
    </div>
</main>
</body>
</html>
