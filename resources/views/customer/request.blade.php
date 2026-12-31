@extends('layouts.customer')

@section('title', __($service['title']))

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('customer.services') }}">{{ __('Services') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ __($service['title']) }}</li>
@endsection

@php
    $cur = config('mdms.currency.symbol');
    $isParcel = $type->value === 'parcel_delivery';
@endphp

@section('content')
    <h1 class="page-title"><i class="bi {{ $type->icon() }} page-ico" aria-hidden="true"></i>{{ __($service['title']) }}</h1>
    <p class="page-sub mb-4">{{ __($service['text']) }}</p>

    <form method="POST" action="{{ route('customer.request.store', ['type' => $type->value]) }}" class="js-once" novalidate>
        @csrf
        <div class="row g-4">
            <div class="col-lg-7">
                {{-- 1. Pickup --}}
                <div class="d-card mb-3">
                    <div class="d-card-body">
                        <div class="form-section-title"><span class="step">1</span> <i class="bi bi-box-arrow-up" aria-hidden="true"></i>{{ __('Pickup') }}</div>
                        <p class="small text-body-secondary mb-3">{{ $isParcel ? __('Where should the driver collect the parcel?') : __('Where should the driver pick you up?') }}</p>

                        <div class="mb-3">
                            <label for="pickup_address" class="form-label"><i class="bi bi-signpost-2" aria-hidden="true"></i>{{ __('Pickup address') }} <span class="text-danger">*</span></label>
                            <textarea id="pickup_address" name="pickup_address" rows="2" maxlength="500"
                                      class="form-control @error('pickup_address') is-invalid @enderror"
                                      placeholder="{{ __('District, street, building, landmark') }}">{{ old('pickup_address') }}</textarea>
                            @error('pickup_address') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="mb-3">
                            <label for="pickup_district" class="form-label"><i class="bi bi-map" aria-hidden="true"></i>{{ __('Pickup area') }} <span class="text-danger">*</span></label>
                            <select id="pickup_district" name="pickup_district" class="form-select @error('pickup_district') is-invalid @enderror">
                                <option value="">{{ __('Choose area…') }}</option>
                                @foreach (\App\Enums\District::options() as $value => $label)
                                    <option value="{{ $value }}" @selected(old('pickup_district') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('pickup_district') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="row g-2 align-items-end mb-2">
                            <div class="col-sm-4">
                                <label for="pickup_latitude" class="form-label small text-body-secondary mb-1">{{ __('Latitude (optional)') }}</label>
                                <input id="pickup_latitude" name="pickup_latitude" type="number" step="0.0000001" value="{{ old('pickup_latitude') }}"
                                       class="form-control form-control-sm @error('pickup_latitude') is-invalid @enderror">
                            </div>
                            <div class="col-sm-4">
                                <label for="pickup_longitude" class="form-label small text-body-secondary mb-1">{{ __('Longitude (optional)') }}</label>
                                <input id="pickup_longitude" name="pickup_longitude" type="number" step="0.0000001" value="{{ old('pickup_longitude') }}"
                                       class="form-control form-control-sm @error('pickup_longitude') is-invalid @enderror">
                            </div>
                            <div class="col-sm-4">
                                <button type="button" class="btn btn-sm btn-outline-secondary w-100 js-locate"
                                        data-lat="#pickup_latitude" data-lng="#pickup_longitude" data-msg="#pickup-loc-msg">
                                    <i class="bi bi-crosshair me-1"></i> {{ __('Use my location') }}
                                </button>
                            </div>
                        </div>
                        <div class="small text-body-secondary mb-3" id="pickup-loc-msg">{{ __('Add coordinates to both points for a distance-based fee.') }}</div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="pickup_contact_name" class="form-label"><i class="bi bi-person" aria-hidden="true"></i>{{ $isParcel ? __('Sender name') : __('Your name') }} <span class="text-danger">*</span></label>
                                <input id="pickup_contact_name" name="pickup_contact_name" type="text" maxlength="150"
                                       value="{{ old('pickup_contact_name', auth()->user()->full_name) }}"
                                       class="form-control @error('pickup_contact_name') is-invalid @enderror" required>
                                @error('pickup_contact_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label for="pickup_contact_phone" class="form-label"><i class="bi bi-telephone" aria-hidden="true"></i>{{ $isParcel ? __('Sender phone') : __('Your phone') }} <span class="text-danger">*</span></label>
                                <input id="pickup_contact_phone" name="pickup_contact_phone" type="tel" placeholder="+252 90 123 4567"
                                       value="{{ old('pickup_contact_phone', auth()->user()->phone) }}"
                                       class="form-control @error('pickup_contact_phone') is-invalid @enderror" required>
                                @error('pickup_contact_phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 2. Drop-off + receiver phone --}}
                @include('customer.partials.delivery-details', ['step' => 2, 'heading' => $isParcel ? __('Drop-off and receiver') : __('Destination')])

                {{-- 3. Payment --}}
                @include('customer.partials.payment', ['step' => 3])
            </div>

            <div class="col-lg-5">
                <div class="d-card sticky-summary">
                    <div class="d-card-body">
                        <h2 class="d-card-title mb-3"><i class="bi bi-calculator" aria-hidden="true"></i>{{ __('Pricing') }}</h2>
                        @if ($rule)
                            <div class="d-flex justify-content-between mb-1"><span class="text-body-secondary"><i class="bi bi-cash-coin me-2" aria-hidden="true"></i>{{ __('Base fee') }}</span><span>{{ $cur }}{{ number_format((float) $rule->base_fee, 2) }}</span></div>
                            <div class="d-flex justify-content-between mb-1"><span class="text-body-secondary"><i class="bi bi-signpost-split me-2" aria-hidden="true"></i>{{ __('Per km') }}</span><span>{{ $cur }}{{ number_format((float) $rule->price_per_km, 2) }}</span></div>
                            <div class="d-flex justify-content-between mb-3"><span class="text-body-secondary"><i class="bi bi-arrow-down-circle me-2" aria-hidden="true"></i>{{ __('Minimum') }}</span><span>{{ $cur }}{{ number_format((float) $rule->min_fee, 2) }}</span></div>
                            <p class="small text-body-secondary">{{ __('The base fee covers the first 4 km. With coordinates for both points we use the real distance; otherwise you pay the base fee.') }}</p>
                        @else
                            <p class="text-danger small">{{ __('Pricing for this service is not configured yet. Please try again later.') }}</p>
                        @endif
                        <button type="submit" class="btn btn-mdms btn-lg w-100" @disabled(! $rule)>
                            <i class="bi bi-send me-1" aria-hidden="true"></i> {{ $isParcel ? __('Request parcel delivery') : __('Request ride') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
    @include('customer.partials.form-scripts')
@endpush
