@extends('layouts.auth')

@section('title', __('Sign in'))

@php($fromOrdering = \Illuminate\Support\Str::contains((string) session('url.intended'), '/customer'))

@section('content')
    <div class="auth-heading">
        <h1>{{ __('Welcome back') }}</h1>
        <p>{{ __('Sign in to pick up where you left off.') }}</p>
    </div>

    @if ($fromOrdering)
        <div class="alert alert-warning d-flex gap-2 align-items-start small" role="status">
            <i class="bi bi-bag-check-fill fs-5"></i>
            <div>
                <strong>{{ __('Sign in to place your order.') }}</strong><br>
                {{ __('No account yet?') }} <a href="{{ route('register') }}" class="fw-semibold">{{ __('Create one, it is free') }}</a>.
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('login.store') }}" class="auth-form" novalidate>
        @csrf

        <div class="mb-3">
            <label for="login" class="form-label">{{ __('Email address') }}</label>
            <input id="login" name="login" type="email" value="{{ old('login') }}" inputmode="email"
                       class="form-control @error('login') is-invalid @enderror"
                       placeholder="you@example.com" autocomplete="username" required autofocus>
                @error('login')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
        </div>

        @error('google')
            <div class="alert alert-danger small">{{ $message }}</div>
        @enderror

        <div class="mb-3">
            <label for="password" class="form-label">{{ __('Password') }}</label>
            <div class="input-group">
                <input id="password" name="password" type="password"
                       class="form-control @error('password') is-invalid @enderror"
                       autocomplete="current-password" required>
                <button class="btn btn-outline-secondary" type="button" data-toggle-password="password" aria-label="{{ __('Show password') }}">
                    <i class="bi bi-eye"></i>
                </button>
                @error('password')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <div class="d-flex flex-wrap justify-content-between gap-2 mb-4">
            <div class="form-check mb-0">
                <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1" @checked(old('remember'))>
                <label class="form-check-label" for="remember">{{ __('Keep me signed in') }}</label>
            </div>
            <a href="{{ route('password.request') }}" class="small fw-semibold">{{ __('Forgot password?') }}</a>
        </div>

        <button type="submit" class="btn btn-mdms btn-lg w-100">
            {{ __('Sign in') }}
        </button>
    </form>

    <div class="auth-divider">{{ __('or') }}</div>

    <a href="{{ route('auth.google.redirect') }}" class="btn btn-outline-secondary btn-lg w-100">
        <i class="bi bi-google me-1"></i> {{ __('Continue with Google') }}
    </a>

    <p class="text-center mt-4 mb-0">{{ __('New to :brand?', ['brand' => config('mdms.brand.name')]) }}
        <a href="{{ route('register') }}" class="fw-semibold">{{ __('Create account') }}</a></p>
@endsection

@push('scripts')
    @include('auth.partials.password-toggle')
@endpush
