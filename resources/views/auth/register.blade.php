@extends('layouts.auth')

@section('title', __('Create account'))
@section('width', 'auth-body-wide')

@section('content')
    <div class="auth-heading">
        <h1>{{ __('Create your account') }}</h1>
        <p>{{ __('Choose how you will use :brand.', ['brand' => config('mdms.brand.name')]) }}</p>
    </div>

    <form method="POST" action="{{ route('register.store') }}" class="auth-form" novalidate>
        @csrf

        {{-- Account type --}}
        <div class="role-picker mb-4" role="radiogroup" aria-label="{{ __('Account type') }}">
            @foreach ([
                'customer' => ['bi-bag', 'Customer', 'Order and send'],
                'driver' => ['bi-scooter', 'Driver', 'Deliver and earn'],
                'merchant' => ['bi-shop', 'Shop', 'Sell online'],
            ] as $value => [$icon, $label, $hint])
                <input type="radio" class="btn-check" name="role" id="role-{{ $value }}" value="{{ $value }}"
                       @checked($selectedRole === $value) autocomplete="off">
                <label class="role-option" for="role-{{ $value }}">
                    <i class="bi {{ $icon }}"></i>
                    <span >{{ __($label) }}</span>
                    <small>{{ __($hint) }}</small>
                </label>
            @endforeach
        </div>
        @error('role') <div class="text-danger small mb-3">{{ $message }}</div> @enderror

        {{-- Common fields --}}
        <div class="row g-3">
            <div class="col-12">
                <label for="full_name" class="form-label">{{ __('Full name') }}</label>
                <input id="full_name" name="full_name" type="text" value="{{ old('full_name') }}" maxlength="150"
                       class="form-control @error('full_name') is-invalid @enderror" autocomplete="name" required>
                @error('full_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-12">
                <label for="email" class="form-label">{{ __('Email address') }}</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="you@example.com"
                       class="form-control @error('email') is-invalid @enderror" autocomplete="email" inputmode="email" required>
                @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                <div class="form-text">{{ __('You sign in with this email.') }}</div>
            </div>
            {{-- Partners must be reachable by phone; customers give a number at checkout instead. --}}
            <fieldset class="col-12 role-only" data-roles="driver merchant">
                <label for="phone" class="form-label">{{ __('Phone number') }}</label>
                <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" placeholder="+252 90 123 4567"
                       class="form-control @error('phone') is-invalid @enderror" autocomplete="tel">
                @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </fieldset>
            <div class="col-md-6">
                <label for="password" class="form-label">{{ __('Password') }}</label>
                <div class="input-group">
                    <input id="password" name="password" type="password"
                           class="form-control @error('password') is-invalid @enderror" autocomplete="new-password" required>
                    <button class="btn btn-outline-secondary" type="button" data-toggle-password="password" aria-label="{{ __('Show password') }}">
                        <i class="bi bi-eye"></i>
                    </button>
                    @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="form-text">{{ __('At least 8 characters, with letters and numbers.') }}</div>
            </div>
            <div class="col-md-6">
                <label for="password_confirmation" class="form-label">{{ __('Confirm password') }}</label>
                <input id="password_confirmation" name="password_confirmation" type="password"
                       class="form-control" autocomplete="new-password" required>
            </div>
        </div>

        {{-- Driver fields --}}
        <fieldset class="role-fields mt-4" data-roles="driver">
            <legend>{{ __('Licence and motorcycle') }}</legend>
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="license_number" class="form-label">{{ __('Licence number') }}</label>
                    <input id="license_number" name="license_number" type="text" value="{{ old('license_number') }}" maxlength="100"
                           class="form-control text-uppercase @error('license_number') is-invalid @enderror">
                    @error('license_number') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6">
                    <label for="motorcycle_plate" class="form-label">{{ __('Plate number') }}</label>
                    <input id="motorcycle_plate" name="motorcycle_plate" type="text" value="{{ old('motorcycle_plate') }}" maxlength="50"
                           class="form-control text-uppercase @error('motorcycle_plate') is-invalid @enderror">
                    @error('motorcycle_plate') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-12">
                    <label for="motorcycle_model" class="form-label">{{ __('Motorcycle model') }} <span class="text-muted fw-normal">({{ __('optional') }})</span></label>
                    <input id="motorcycle_model" name="motorcycle_model" type="text" value="{{ old('motorcycle_model') }}" maxlength="100"
                           placeholder="Bajaj Boxer 150" class="form-control @error('motorcycle_model') is-invalid @enderror">
                    @error('motorcycle_model') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-12">
                    <label for="district" class="form-label">{{ __('Working area') }}</label>
                    <select id="district" name="district" class="form-select @error('district') is-invalid @enderror">
                        <option value="">{{ __('Choose area…') }}</option>
                        @foreach (\App\Enums\District::options() as $value => $label)
                            <option value="{{ $value }}" @selected(old('district') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('district') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>
            <p class="small text-muted mt-2 mb-0">{{ __('We verify your details before you can take deliveries.') }}</p>
        </fieldset>

        {{-- Merchant fields --}}
        <fieldset class="role-fields mt-4" data-roles="merchant">
            <legend>{{ __('Shop details') }}</legend>
            <div class="row g-3">
                <div class="col-md-7">
                    <label for="shop_name" class="form-label">{{ __('Business name') }}</label>
                    <input id="shop_name" name="shop_name" type="text" value="{{ old('shop_name') }}" maxlength="150"
                           class="form-control @error('shop_name') is-invalid @enderror">
                    @error('shop_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-5">
                    <label for="shop_type" class="form-label">{{ __('Type') }}</label>
                    <select id="shop_type" name="shop_type" class="form-select @error('shop_type') is-invalid @enderror">
                        <option value="">{{ __('Choose…') }}</option>
                        @foreach (\App\Enums\ShopType::options() as $value => $label)
                            <option value="{{ $value }}" @selected(old('shop_type') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('shop_type') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-12">
                    <label for="shop_address" class="form-label">{{ __('Address') }}</label>
                    <input id="shop_address" name="shop_address" type="text" value="{{ old('shop_address') }}" maxlength="500"
                           placeholder="{{ __('Street, district') }}, {{ config('mdms.market.city') }}"
                           class="form-control @error('shop_address') is-invalid @enderror">
                    @error('shop_address') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-12">
                    <label for="shop_district" class="form-label">{{ __('Area') }}</label>
                    <select id="shop_district" name="district" class="form-select @error('district') is-invalid @enderror">
                        <option value="">{{ __('Choose area…') }}</option>
                        @foreach (\App\Enums\District::options() as $value => $label)
                            <option value="{{ $value }}" @selected(old('district') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('district') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6">
                    <label for="latitude" class="form-label">{{ __('Latitude') }} <span class="text-muted fw-normal">({{ __('optional') }})</span></label>
                    <input id="latitude" name="latitude" type="number" step="0.0000001" value="{{ old('latitude') }}"
                           placeholder="{{ config('mdms.market.latitude') }}" class="form-control @error('latitude') is-invalid @enderror">
                    @error('latitude') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-6">
                    <label for="longitude" class="form-label">{{ __('Longitude') }} <span class="text-muted fw-normal">({{ __('optional') }})</span></label>
                    <input id="longitude" name="longitude" type="number" step="0.0000001" value="{{ old('longitude') }}"
                           placeholder="{{ config('mdms.market.longitude') }}" class="form-control @error('longitude') is-invalid @enderror">
                    @error('longitude') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-12">
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="use-location">
                        <i class="bi bi-crosshair me-1"></i> {{ __('Use my location') }}
                    </button>
                    <span class="small text-muted ms-2" id="location-msg"></span>
                </div>
                <div class="col-12">
                    <label for="shop_description" class="form-label">{{ __('Description') }} <span class="text-muted fw-normal">({{ __('optional') }})</span></label>
                    <textarea id="shop_description" name="shop_description" rows="2" maxlength="2000"
                              class="form-control @error('shop_description') is-invalid @enderror">{{ old('shop_description') }}</textarea>
                    @error('shop_description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>
            <p class="small text-muted mt-2 mb-0">{{ __('Customers see your shop once we approve it.') }}</p>
        </fieldset>

        <div class="form-check mt-4">
            <input class="form-check-input @error('terms') is-invalid @enderror" type="checkbox" name="terms" id="terms" value="1" @checked(old('terms'))>
            <label class="form-check-label" for="terms">{{ __('I agree to the terms of service and privacy policy') }}</label>
            @error('terms') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <button type="submit" class="btn btn-mdms btn-lg w-100 mt-4">
            {{ __('Create account') }}
        </button>
    </form>

    <p class="text-center text-muted mt-4 mb-0">
        {{ __('Already have an account?') }} <a href="{{ route('login') }}" class="fw-semibold">{{ __('Sign in') }}</a>
    </p>
@endsection

@push('scripts')
    @include('auth.partials.password-toggle')
    <script>
        // Show only the fieldset for the selected account type; hidden fields are disabled so they aren't submitted.
        (function () {
            var radios = document.querySelectorAll('input[name="role"]');
            var sets = document.querySelectorAll('.role-fields, .role-only');
            function sync() {
                var role = document.querySelector('input[name="role"]:checked').value;
                sets.forEach(function (set) {
                    var active = set.dataset.roles.split(' ').indexOf(role) !== -1;
                    set.hidden = !active;
                    set.disabled = !active;
                });
            }
            radios.forEach(function (r) { r.addEventListener('change', sync); });
            sync();

            var btn = document.getElementById('use-location');
            var msg = document.getElementById('location-msg');
            btn.addEventListener('click', function () {
                if (!navigator.geolocation) { msg.textContent = @json(__('Location is not supported by this browser.')); return; }
                msg.textContent = @json(__('Getting your location…'));
                navigator.geolocation.getCurrentPosition(function (pos) {
                    document.getElementById('latitude').value = pos.coords.latitude.toFixed(7);
                    document.getElementById('longitude').value = pos.coords.longitude.toFixed(7);
                    msg.textContent = @json(__('Location added.'));
                }, function () { msg.textContent = @json(__('Could not get your location. You can type it instead.')); });
            });
        })();
    </script>
@endpush
