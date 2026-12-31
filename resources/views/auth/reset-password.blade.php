@extends('layouts.auth')

@section('title', __('Choose a new password'))

@section('content')
    <div class="auth-heading">
        <h1>{{ __('Choose a new password') }}</h1>
        <p>{{ __('Use at least 8 characters, with letters and numbers.') }}</p>
    </div>

    <form method="POST" action="{{ route('password.update') }}" class="auth-form" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div class="mb-3">
            <label for="email" class="form-label">{{ __('Email address') }}</label>
            <input id="email" name="email" type="email" value="{{ old('email', $email) }}" inputmode="email"
                       class="form-control @error('email') is-invalid @enderror" autocomplete="username" required>
                @error('email')
                    <div class="invalid-feedback">{{ $message }} <a href="{{ route('password.request') }}">{{ __('Get a new link') }}</a></div>
                @enderror
        </div>

        <div class="mb-3">
            <label for="password" class="form-label">{{ __('New password') }}</label>
            <div class="input-group">
                <input id="password" name="password" type="password"
                       class="form-control @error('password') is-invalid @enderror" autocomplete="new-password" required autofocus>
                <button class="btn btn-outline-secondary" type="button" data-toggle-password="password" aria-label="{{ __('Show password') }}">
                    <i class="bi bi-eye"></i>
                </button>
                @error('password')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <div class="mb-4">
            <label for="password_confirmation" class="form-label">{{ __('Repeat new password') }}</label>
            <input id="password_confirmation" name="password_confirmation" type="password"
                       class="form-control" autocomplete="new-password" required>
        </div>

        <button type="submit" class="btn btn-mdms btn-lg w-100">{{ __('Save new password') }}</button>
    </form>
@endsection

@push('scripts')
    @include('auth.partials.password-toggle')
@endpush
