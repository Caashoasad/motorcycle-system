@extends('layouts.auth')

@section('title', 'Sign in')

@php($fromOrdering = \Illuminate\Support\Str::contains((string) session('url.intended'), '/customer'))

@section('content')
    <h1 class="h3 mb-1">Welcome back</h1>
    <p class="text-muted mb-4">Sign in with your email address to continue.</p>

    @if ($fromOrdering)
        <div class="alert alert-warning d-flex gap-2 align-items-start small" role="status">
            <i class="bi bi-bag-check-fill fs-5"></i>
            <div>
                <strong>Sign in to place your order.</strong><br>
                No account yet? <a href="{{ route('register') }}" class="fw-semibold">Create one in a minute</a>, it's free.
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('login.store') }}" novalidate>
        @csrf

        <div class="mb-3">
            <label for="login" class="form-label fw-medium">Email address</label>
            <div class="input-group input-group-lg">
                <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                <input id="login" name="login" type="email" value="{{ old('login') }}" inputmode="email"
                       class="form-control @error('login') is-invalid @enderror"
                       placeholder="you@example.com" autocomplete="username" required autofocus>
                @error('login')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        @error('google')
            <div class="alert alert-danger small">{{ $message }}</div>
        @enderror

        <div class="mb-3">
            <label for="password" class="form-label fw-medium">Password</label>
            <div class="input-group input-group-lg">
                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                <input id="password" name="password" type="password"
                       class="form-control @error('password') is-invalid @enderror"
                       autocomplete="current-password" required>
                <button class="btn btn-outline-secondary" type="button" data-toggle-password="password" aria-label="Show password">
                    <i class="bi bi-eye"></i>
                </button>
                @error('password')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <div class="form-check mb-4">
            <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1" @checked(old('remember'))>
            <label class="form-check-label" for="remember">Keep me signed in</label>
        </div>

        <button type="submit" class="btn btn-mdms btn-lg w-100">
            <i class="bi bi-box-arrow-in-right me-1"></i> Sign in
        </button>
    </form>

    <div class="auth-divider my-4"><span>or</span></div>

    <a href="{{ route('auth.google.redirect') }}" class="btn btn-outline-secondary btn-lg w-100">
        <i class="bi bi-google me-1"></i> Continue with Google
    </a>

    <div class="auth-divider my-4"><span>New to {{ config('mdms.brand.name') }}?</span></div>

    <a href="{{ route('register') }}" class="btn btn-outline-secondary btn-lg w-100">
        <i class="bi bi-person-plus me-1"></i> Create a customer account
    </a>
@endsection

@push('scripts')
    @include('auth.partials.password-toggle')
@endpush
