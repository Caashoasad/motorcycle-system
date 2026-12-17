@extends('layouts.customer')

@section('title', 'Profile')

@section('content')
    <h1 class="page-title mb-1">My profile</h1>
    <p class="page-sub mb-4">Your details are used for deliveries and sign-in.</p>

    <div class="row g-4">
        <div class="col-lg-7">
            <form method="POST" action="{{ route('customer.profile.update') }}" class="d-card" novalidate>
                @csrf @method('PUT')
                <div class="d-card-body">
                    <h2 class="d-card-title mb-3"><i class="bi bi-person-circle text-mdms-orange me-1"></i> Personal details</h2>
                    <div class="mb-3">
                        <label for="full_name" class="form-label fw-medium">Full name</label>
                        <input id="full_name" name="full_name" value="{{ old('full_name', $user->full_name) }}" maxlength="150" required autocomplete="name"
                               class="form-control @error('full_name') is-invalid @enderror">
                        @error('full_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label for="email" class="form-label fw-medium">Email address</label>
                            <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required autocomplete="email"
                                   class="form-control @error('email') is-invalid @enderror">
                            @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <div class="form-text">You sign in with this email.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="phone" class="form-label fw-medium">Phone number <span class="text-body-secondary fw-normal">(optional)</span></label>
                            <input id="phone" name="phone" type="tel" value="{{ old('phone', $user->phone) }}" autocomplete="tel"
                                   placeholder="+252 90 123 4567" class="form-control @error('phone') is-invalid @enderror">
                            @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <div class="form-text">Pre-filled at checkout so drivers can call you.</div>
                        </div>
                    </div>
                    <button class="btn btn-mdms" type="submit"><i class="bi bi-check-lg me-1"></i> Save details</button>
                </div>
            </form>
        </div>

        <div class="col-lg-5">
            <form method="POST" action="{{ route('customer.profile.password') }}" class="d-card mb-3" novalidate>
                @csrf @method('PUT')
                <div class="d-card-body">
                    <h2 class="d-card-title mb-3"><i class="bi bi-shield-lock text-mdms-orange me-1"></i> Change password</h2>
                    @foreach ([
                        'current_password' => ['Current password', 'current-password'],
                        'password' => ['New password', 'new-password'],
                        'password_confirmation' => ['Confirm new password', 'new-password'],
                    ] as $field => [$label, $ac])
                        <div class="mb-3">
                            <label for="{{ $field }}" class="form-label fw-medium">{{ $label }}</label>
                            <input id="{{ $field }}" name="{{ $field }}" type="password" autocomplete="{{ $ac }}" required
                                   class="form-control @error($field, 'password') is-invalid @enderror">
                            @error($field, 'password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    @endforeach
                    <div class="form-text mb-3">At least 8 characters, with letters and numbers.</div>
                    <button class="btn btn-navy" type="submit"><i class="bi bi-key me-1"></i> Update password</button>
                </div>
            </form>

            <div class="d-card">
                <div class="d-card-body small text-body-secondary">
                    <i class="bi bi-calendar-check me-1"></i> Member since {{ $user->created_at->format('F Y') }}
                    · <a href="{{ route('customer.addresses.index') }}">Manage saved addresses</a>
                </div>
            </div>
        </div>
    </div>
@endsection
