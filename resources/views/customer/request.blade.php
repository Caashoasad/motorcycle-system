@extends('layouts.customer')

@section('title', $service['title'])

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('customer.services') }}">Services</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $service['title'] }}</li>
@endsection

@php
    $cur = config('mdms.currency.symbol');
    $isParcel = $type->value === 'parcel_delivery';
@endphp

@section('content')
    <div class="d-flex align-items-center gap-3 mb-4">
        <span class="kpi-ico" style="width:52px;height:52px;font-size:1.4rem"><i class="bi {{ $service['icon'] }}"></i></span>
        <div>
            <h1 class="page-title mb-0">{{ $service['title'] }}</h1>
            <p class="page-sub">{{ $service['text'] }}</p>
        </div>
    </div>

    <form method="POST" action="{{ route('customer.request.store', ['type' => $type->value]) }}" class="js-once" novalidate>
        @csrf
        <div class="row g-4">
            <div class="col-lg-7">
                {{-- 1. Pickup --}}
                <div class="d-card mb-3">
                    <div class="d-card-body">
                        <div class="form-section-title"><span class="step">1</span> Pickup</div>
                        <p class="small text-body-secondary mb-3">{{ $isParcel ? 'Where should the driver collect the parcel?' : 'Where should the driver pick you up?' }}</p>

                        <div class="mb-3">
                            <label for="pickup_address" class="form-label fw-medium">Pickup address <span class="text-danger">*</span></label>
                            <textarea id="pickup_address" name="pickup_address" rows="2" maxlength="500"
                                      class="form-control @error('pickup_address') is-invalid @enderror"
                                      placeholder="District, street, building, landmark">{{ old('pickup_address') }}</textarea>
                            @error('pickup_address') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="mb-3">
                            <label for="pickup_district" class="form-label fw-medium">Pickup area <span class="text-danger">*</span></label>
                            <select id="pickup_district" name="pickup_district" class="form-select @error('pickup_district') is-invalid @enderror">
                                <option value="">Choose area…</option>
                                @foreach (\App\Enums\District::options() as $value => $label)
                                    <option value="{{ $value }}" @selected(old('pickup_district') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('pickup_district') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="row g-2 align-items-end mb-2">
                            <div class="col-sm-4">
                                <label for="pickup_latitude" class="form-label small text-body-secondary mb-1">Latitude (optional)</label>
                                <input id="pickup_latitude" name="pickup_latitude" type="number" step="0.0000001" value="{{ old('pickup_latitude') }}"
                                       class="form-control form-control-sm @error('pickup_latitude') is-invalid @enderror">
                            </div>
                            <div class="col-sm-4">
                                <label for="pickup_longitude" class="form-label small text-body-secondary mb-1">Longitude (optional)</label>
                                <input id="pickup_longitude" name="pickup_longitude" type="number" step="0.0000001" value="{{ old('pickup_longitude') }}"
                                       class="form-control form-control-sm @error('pickup_longitude') is-invalid @enderror">
                            </div>
                            <div class="col-sm-4">
                                <button type="button" class="btn btn-sm btn-outline-secondary w-100 js-locate"
                                        data-lat="#pickup_latitude" data-lng="#pickup_longitude" data-msg="#pickup-loc-msg">
                                    <i class="bi bi-crosshair me-1"></i> Use my location
                                </button>
                            </div>
                        </div>
                        <div class="small text-body-secondary mb-3" id="pickup-loc-msg">Add coordinates to both points for a distance-based fee.</div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="pickup_contact_name" class="form-label fw-medium">{{ $isParcel ? 'Sender name' : 'Your name' }} <span class="text-danger">*</span></label>
                                <input id="pickup_contact_name" name="pickup_contact_name" type="text" maxlength="150"
                                       value="{{ old('pickup_contact_name', auth()->user()->full_name) }}"
                                       class="form-control @error('pickup_contact_name') is-invalid @enderror" required>
                                @error('pickup_contact_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label for="pickup_contact_phone" class="form-label fw-medium">{{ $isParcel ? 'Sender phone' : 'Your phone' }} <span class="text-danger">*</span></label>
                                <input id="pickup_contact_phone" name="pickup_contact_phone" type="tel" placeholder="+252 90 123 4567"
                                       value="{{ old('pickup_contact_phone', auth()->user()->phone) }}"
                                       class="form-control @error('pickup_contact_phone') is-invalid @enderror" required>
                                @error('pickup_contact_phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 2. Drop-off + receiver phone --}}
                @include('customer.partials.delivery-details', ['step' => 2, 'heading' => $isParcel ? 'Drop-off & receiver' : 'Destination'])

                {{-- 3. Payment --}}
                @include('customer.partials.payment', ['step' => 3])
            </div>

            <div class="col-lg-5">
                <div class="d-card sticky-summary">
                    <div class="d-card-body">
                        <h2 class="d-card-title mb-3">Pricing</h2>
                        @if ($rule)
                            <div class="d-flex justify-content-between mb-1"><span class="text-body-secondary">Base fee</span><span>{{ $cur }}{{ number_format((float) $rule->base_fee, 2) }}</span></div>
                            <div class="d-flex justify-content-between mb-1"><span class="text-body-secondary">Per km</span><span>{{ $cur }}{{ number_format((float) $rule->price_per_km, 2) }}</span></div>
                            <div class="d-flex justify-content-between mb-3"><span class="text-body-secondary">Minimum</span><span>{{ $cur }}{{ number_format((float) $rule->min_fee, 2) }}</span></div>
                            <p class="small text-body-tertiary">The first 4 km cost $1.50. Each additional kilometer adds $0.80. With coordinates for both points we use the real distance; otherwise you pay the base fee.</p>
                        @else
                            <p class="text-danger small">Pricing for this service is not configured yet. Please try again later.</p>
                        @endif
                        <button type="submit" class="btn btn-mdms btn-lg w-100" @disabled(! $rule)>
                            <i class="bi bi-send me-1"></i> {{ $isParcel ? 'Request parcel delivery' : 'Request pickup' }}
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
