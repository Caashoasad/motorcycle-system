@extends('layouts.auth')

@section('title', 'Choose a new password')

@section('content')
    <div class="auth-heading">
        <h1 class="h2 mb-2">Choose a new password</h1>
        <p class="text-muted mb-0">Use at least 8 characters, with letters and numbers.</p>
    </div>

    <form method="POST" action="{{ route('password.update') }}" class="auth-form" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div class="mb-3">
            <label for="email" class="form-label fw-medium">Email address</label>
            <div class="input-group input-group-lg">
                <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                <input id="email" name="email" type="email" value="{{ old('email', $email) }}" inputmode="email"
                       class="form-control @error('email') is-invalid @enderror" autocomplete="username" required>
                @error('email')
                    <div class="invalid-feedback">{{ $message }} <a href="{{ route('password.request') }}">Get a new link</a></div>
                @enderror
            </div>
        </div>

        <div class="mb-3">
            <label for="password" class="form-label fw-medium">New password</label>
            <div class="input-group input-group-lg">
                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                <input id="password" name="password" type="password"
                       class="form-control @error('password') is-invalid @enderror" autocomplete="new-password" required autofocus>
                <button class="btn btn-outline-secondary" type="button" data-toggle-password="password" aria-label="Show password">
                    <i class="bi bi-eye"></i>
                </button>
                @error('password')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <div class="mb-4">
            <label for="password_confirmation" class="form-label fw-medium">Repeat new password</label>
            <div class="input-group input-group-lg">
                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                <input id="password_confirmation" name="password_confirmation" type="password"
                       class="form-control" autocomplete="new-password" required>
            </div>
        </div>

        <button type="submit" class="btn btn-mdms btn-lg w-100"><i class="bi bi-check2 me-1"></i> Save new password</button>
    </form>
@endsection

@push('scripts')
    @include('auth.partials.password-toggle')
@endpush
