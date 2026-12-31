@extends('layouts.auth')

@section('title', 'Forgot password')

@section('content')
    <div class="auth-heading">
        <h1 class="h2 mb-2">Forgot your password?</h1>
        <p class="text-muted mb-0">Enter your account email and we will send you a link to choose a new one.</p>
    </div>

    <form method="POST" action="{{ route('password.email') }}" class="auth-form" novalidate>
        @csrf
        <div class="mb-4">
            <label for="email" class="form-label fw-medium">Email address</label>
            <div class="input-group input-group-lg">
                <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                <input id="email" name="email" type="email" value="{{ old('email') }}" inputmode="email"
                       class="form-control @error('email') is-invalid @enderror"
                       placeholder="you@example.com" autocomplete="username" required autofocus>
                @error('email')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>
        <button type="submit" class="btn btn-mdms btn-lg w-100"><i class="bi bi-send me-1"></i> Email reset link</button>
    </form>

    <p class="text-center mt-4 mb-0"><a href="{{ route('login') }}" class="fw-semibold"><i class="bi bi-arrow-left me-1"></i>Back to sign in</a></p>
@endsection
