@extends('layouts.auth')

@section('title', __('Forgot password'))

@section('content')
    <div class="auth-heading">
        <h1>{{ __('Forgot your password?') }}</h1>
        <p>{{ __('Enter your account email and we will send you a link to choose a new one.') }}</p>
    </div>

    <form method="POST" action="{{ route('password.email') }}" class="auth-form" novalidate>
        @csrf
        <div class="mb-4">
            <label for="email" class="form-label">{{ __('Email address') }}</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" inputmode="email"
                       class="form-control @error('email') is-invalid @enderror"
                       placeholder="you@example.com" autocomplete="username" required autofocus>
                @error('email')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
        </div>
        <button type="submit" class="btn btn-mdms btn-lg w-100">{{ __('Email reset link') }}</button>
    </form>

    <p class="text-center mt-4 mb-0"><a href="{{ route('login') }}" class="fw-semibold"><i class="bi bi-arrow-left me-1"></i>{{ __('Back to sign in') }}</a></p>
@endsection
