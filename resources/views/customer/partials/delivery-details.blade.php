{{--
    Drop-off address + receiver phone. Used by checkout and parcel/pickup requests.
    Expects: $addresses (customer's saved addresses), $step (section number), $heading.
--}}
@php
    $user = auth()->user();
    $selectedAddress = old('address_id', $addresses->firstWhere('is_default', true)?->id ?? '');
@endphp

<div class="d-card mb-3">
    <div class="d-card-body">
        <div class="form-section-title"><span class="step">{{ $step }}</span> <i class="bi bi-geo-alt" aria-hidden="true"></i>{{ $heading ?? __('Delivery address') }}</div>
        <p class="small text-body-secondary mb-3">{{ __('Where should the driver bring it?') }}</p>

        @if ($addresses->isNotEmpty())
            <div class="row g-2 mb-3" role="radiogroup" aria-label="{{ __('Saved addresses') }}">
                @foreach ($addresses as $addr)
                    <div class="col-md-6">
                        <input type="radio" class="btn-check js-address-choice" name="address_id" id="addr-{{ $addr->id }}"
                               value="{{ $addr->id }}" @checked((string) $selectedAddress === (string) $addr->id)>
                        <label class="saved-address" for="addr-{{ $addr->id }}">
                            <span class="fw-semibold d-block"><i class="bi bi-geo-alt me-1 text-mdms-orange"></i>{{ $addr->address_name ?? __('Saved address') }}
                                @if ($addr->is_default)<span class="st-badge secondary ms-1">{{ __('Default') }}</span>@endif
                            </span>
                            <span class="small text-body-secondary">{{ $addr->full_address }}</span>
                            @if ($addr->district)
                                <span class="small fw-semibold text-mdms-orange d-block">{{ $addr->district->label() }}</span>
                            @endif
                        </label>
                    </div>
                @endforeach
                <div class="col-md-6">
                    <input type="radio" class="btn-check js-address-choice" name="address_id" id="addr-new" value=""
                           @checked((string) $selectedAddress === '')>
                    <label class="saved-address" for="addr-new">
                        <span class="fw-semibold d-block"><i class="bi bi-plus-circle me-1 text-mdms-orange"></i>{{ __('New address') }}</span>
                        <span class="small text-body-secondary">{{ __('Type a different delivery address') }}</span>
                    </label>
                </div>
            </div>
            @error('address_id') <div class="text-danger small mb-2">{{ $message }}</div> @enderror
        @endif

        <div class="js-new-address" @if ($addresses->isNotEmpty() && (string) $selectedAddress !== '') hidden @endif>
            <div class="mb-3">
                <label for="address" class="form-label"><i class="bi bi-signpost-2" aria-hidden="true"></i>{{ __('Full address') }} <span class="text-danger">*</span></label>
                <textarea id="address" name="address" rows="2" maxlength="500"
                          class="form-control @error('address') is-invalid @enderror"
                          placeholder="{{ __('District, street, building, landmark') }}">{{ old('address') }}</textarea>
            </div>
            <div class="mb-3">
                <label for="district" class="form-label"><i class="bi bi-map" aria-hidden="true"></i>{{ __('Area') }} <span class="text-danger">*</span></label>
                <select id="district" name="district" class="form-select @error('district') is-invalid @enderror">
                    <option value="">{{ __('Choose area…') }}</option>
                    @foreach (\App\Enums\District::options() as $value => $label)
                        <option value="{{ $value }}" @selected(old('district') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('district') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="row g-2 align-items-end mb-2">
                <div class="col-sm-4">
                    <label for="latitude" class="form-label small text-body-secondary mb-1">{{ __('Latitude (optional)') }}</label>
                    <input id="latitude" name="latitude" type="number" step="0.0000001" value="{{ old('latitude') }}"
                           class="form-control form-control-sm @error('latitude') is-invalid @enderror">
                </div>
                <div class="col-sm-4">
                    <label for="longitude" class="form-label small text-body-secondary mb-1">{{ __('Longitude (optional)') }}</label>
                    <input id="longitude" name="longitude" type="number" step="0.0000001" value="{{ old('longitude') }}"
                           class="form-control form-control-sm @error('longitude') is-invalid @enderror">
                </div>
                <div class="col-sm-4">
                    <button type="button" class="btn btn-sm btn-outline-secondary w-100 js-locate"
                            data-lat="#latitude" data-lng="#longitude" data-msg="#loc-msg">
                        <i class="bi bi-crosshair me-1"></i> {{ __('Use my location') }}
                    </button>
                </div>
            </div>
            <div class="small text-body-secondary mb-3" id="loc-msg">{{ __('Sharing your location gives a more accurate delivery fee.') }}</div>
            @error('latitude') <div class="text-danger small mb-2">{{ $message }}</div> @enderror

            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="save_address" id="save_address" value="1" @checked(old('save_address'))>
                <label class="form-check-label" for="save_address"><i class="bi bi-bookmark me-1 text-mdms-orange" aria-hidden="true"></i>{{ __('Save this address for next time') }}</label>
            </div>
            <input type="text" name="address_name" value="{{ old('address_name') }}" maxlength="100"
                   class="form-control form-control-sm mt-2" placeholder="{{ __('Name it, e.g. Home or Office') }}" aria-label="{{ __('Address name') }}">
        </div>
        @error('address')
            <div class="text-danger small mb-3">{{ $message }}</div>
        @enderror

        <hr class="my-4">

        <div class="form-section-title"><i class="bi bi-telephone" aria-hidden="true"></i>{{ __('Who should the driver call?') }}</div>
        <p class="small text-body-secondary mb-3">{{ __('The driver calls this number on arrival.') }}</p>
        <div class="row g-3">
            <div class="col-md-6">
                <label for="contact_name" class="form-label"><i class="bi bi-person" aria-hidden="true"></i>{{ __('Name') }} <span class="text-danger">*</span></label>
                <input id="contact_name" name="contact_name" type="text" maxlength="150"
                       value="{{ old('contact_name', $user->full_name) }}" autocomplete="name"
                       class="form-control @error('contact_name') is-invalid @enderror" required>
                @error('contact_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-6">
                <label for="contact_phone" class="form-label"><i class="bi bi-telephone" aria-hidden="true"></i>{{ __('Phone number') }} <span class="text-danger">*</span></label>
                <input id="contact_phone" name="contact_phone" type="tel"
                       value="{{ old('contact_phone', $user->phone) }}" placeholder="+252 90 123 4567" autocomplete="tel"
                       class="form-control @error('contact_phone') is-invalid @enderror" required>
                @error('contact_phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
        </div>
    </div>
</div>
