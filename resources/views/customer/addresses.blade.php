@extends('layouts.customer')

@section('title', __('Saved addresses'))

@php($form = $editing ?? null)

@section('content')
    <h1 class="page-title mb-1"><i class="bi bi-geo-alt page-ico" aria-hidden="true"></i>{{ __('Saved addresses') }}</h1>
    <p class="page-sub mb-4">{{ __('Pick these at checkout instead of typing your address every time.') }}</p>

    <div class="row g-4">
        <div class="col-lg-7">
            @forelse ($addresses as $a)
                <div class="d-card mb-3">
                    <div class="d-card-body d-flex gap-3">
                        <span class="kpi-ico"><i class="bi {{ $a->is_default ? 'bi-house-heart' : 'bi-geo-alt' }}"></i></span>
                        <div class="flex-grow-1 min-w-0">
                            <div class="fw-semibold">{{ $a->address_name ?? __('Saved address') }}
                                @if ($a->is_default)<span class="st-badge warning ms-1">{{ __('Default') }}</span>@endif
                            </div>
                            <div class="text-body-secondary">{{ $a->full_address }}</div>
                            @if ($a->district)
                                <div class="small fw-semibold text-mdms-orange">{{ $a->district->label() }}</div>
                            @endif
                            @if ($a->latitude && $a->longitude)
                                <a href="https://www.openstreetmap.org/?mlat={{ $a->latitude }}&mlon={{ $a->longitude }}#map=17/{{ $a->latitude }}/{{ $a->longitude }}"
                                   target="_blank" rel="noopener" class="small"><i class="bi bi-map me-1"></i>{{ $a->latitude }}, {{ $a->longitude }}</a>
                            @else
                                <span class="small text-body-tertiary">{{ __('No map location') }}</span>
                            @endif
                        </div>
                        <div class="d-flex flex-column gap-1 text-nowrap">
                            <a href="{{ route('customer.addresses.index', ['edit' => $a->id]) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i> {{ __('Edit') }}</a>
                            @unless ($a->is_default)
                                <form method="POST" action="{{ route('customer.addresses.default', $a) }}">
                                    @csrf @method('PATCH')
                                    <button class="btn btn-sm btn-outline-secondary w-100" type="submit"><i class="bi bi-star"></i> {{ __('Default') }}</button>
                                </form>
                            @endunless
                            <form method="POST" action="{{ route('customer.addresses.destroy', $a) }}"
                                  data-confirm="{{ __('Delete “:name”?', ['name' => $a->address_name]) }}" onsubmit="return confirm(this.dataset.confirm)">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger w-100" type="submit"><i class="bi bi-trash"></i> {{ __('Delete') }}</button>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <div class="d-card empty-state"><i class="bi bi-geo-alt"></i>{{ __('No saved addresses yet. Add your home or office.') }}</div>
            @endforelse
        </div>

        <div class="col-lg-5">
            <form method="POST" class="d-card sticky-summary" novalidate
                  action="{{ $form ? route('customer.addresses.update', $form) : route('customer.addresses.store') }}">
                @csrf
                @if ($form) @method('PUT') @endif
                <div class="d-card-body">
                    <h2 class="d-card-title mb-3"><i class="bi {{ $form ? 'bi-pencil' : 'bi-plus-circle' }}" aria-hidden="true"></i>{{ $form ? __('Edit address') : __('Add an address') }}</h2>
                    <div class="mb-3">
                        <label for="address_name" class="form-label"><i class="bi bi-bookmark" aria-hidden="true"></i>{{ __('Name') }}</label>
                        <input id="address_name" name="address_name" maxlength="100" required placeholder="{{ __('Home, Office…') }}"
                               value="{{ old('address_name', $form?->address_name) }}" class="form-control @error('address_name') is-invalid @enderror">
                        @error('address_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="mb-3">
                        <label for="full_address" class="form-label"><i class="bi bi-signpost-2" aria-hidden="true"></i>{{ __('Full address') }}</label>
                        <textarea id="full_address" name="full_address" rows="2" maxlength="500" required
                                  placeholder="{{ __('District, street, building, landmark') }}"
                                  class="form-control @error('full_address') is-invalid @enderror">{{ old('full_address', $form?->full_address) }}</textarea>
                        @error('full_address') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="mb-3">
                        <label for="district" class="form-label"><i class="bi bi-map" aria-hidden="true"></i>{{ __('Area') }}</label>
                        <select id="district" name="district" required
                                class="form-select @error('district') is-invalid @enderror">
                            <option value="">{{ __('Choose area…') }}</option>
                            @foreach (\App\Enums\District::options() as $value => $label)
                                <option value="{{ $value }}" @selected(old('district', $form?->district?->value) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('district') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label for="latitude" class="form-label small text-body-secondary mb-1">{{ __('Latitude') }}</label>
                            <input id="latitude" name="latitude" type="number" step="0.0000001" value="{{ old('latitude', $form?->latitude) }}"
                                   class="form-control form-control-sm @error('latitude') is-invalid @enderror">
                        </div>
                        <div class="col-6">
                            <label for="longitude" class="form-label small text-body-secondary mb-1">{{ __('Longitude') }}</label>
                            <input id="longitude" name="longitude" type="number" step="0.0000001" value="{{ old('longitude', $form?->longitude) }}"
                                   class="form-control form-control-sm @error('longitude') is-invalid @enderror">
                        </div>
                    </div>
                    @error('latitude') <div class="text-danger small mb-2">{{ $message }}</div> @enderror
                    <button type="button" class="btn btn-sm btn-outline-secondary mb-1 js-locate" data-lat="#latitude" data-lng="#longitude" data-msg="#loc-msg">
                        <i class="bi bi-crosshair me-1"></i> {{ __('Use my location') }}
                    </button>
                    <div class="small text-body-secondary mb-3" id="loc-msg"></div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="is_default" id="is_default" value="1" @checked(old('is_default', $form?->is_default))>
                        <label class="form-check-label" for="is_default"><i class="bi bi-star me-1 text-mdms-orange" aria-hidden="true"></i>{{ __('Use as my default address') }}</label>
                    </div>
                    <button class="btn btn-mdms w-100" type="submit"><i class="bi bi-check-lg me-1" aria-hidden="true"></i> {{ $form ? __('Save changes') : __('Add address') }}</button>
                    @if ($form)
                        <a href="{{ route('customer.addresses.index') }}" class="btn btn-link w-100">{{ __('Cancel') }}</a>
                    @endif
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    @include('customer.partials.form-scripts')
@endpush
