@extends('layouts.dashboard')

@section('title', 'Shop profile')

@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">Shop profile</li>
@endsection

@section('content')
    <div class="mb-4">
        <div class="page-eyebrow">Store</div>
        <h1 class="page-title">Shop profile</h1>
        <p class="page-sub">Keep your business details and pickup location up to date for customers and drivers.</p>
    </div>

    <div class="row g-3">
        <div class="col-xl-8">
            <form method="POST" action="{{ route('merchant.profile.update') }}" class="d-card">
                @csrf @method('PUT')
                <div class="d-card-body">
                    <div class="mb-3">
                        <label for="shop_name" class="form-label fw-medium">Business name</label>
                        <input id="shop_name" name="shop_name" value="{{ old('shop_name', $merchant->shop_name) }}" maxlength="150" required
                               class="form-control @error('shop_name') is-invalid @enderror">
                        @error('shop_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label for="description" class="form-label fw-medium">Description <span class="text-body-secondary fw-normal">(optional)</span></label>
                        <textarea id="description" name="description" rows="4" maxlength="2000"
                                  class="form-control @error('description') is-invalid @enderror">{{ old('description', $merchant->description) }}</textarea>
                        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label for="address" class="form-label fw-medium">Pickup address</label>
                        <textarea id="address" name="address" rows="2" maxlength="1000" required
                                  class="form-control @error('address') is-invalid @enderror">{{ old('address', $merchant->address) }}</textarea>
                        @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label for="district" class="form-label fw-medium">Area</label>
                        <select id="district" name="district" required
                                class="form-select @error('district') is-invalid @enderror">
                            <option value="">Choose area…</option>
                            @foreach (\App\Enums\District::options() as $value => $label)
                                <option value="{{ $value }}" @selected(old('district', $merchant->district?->value) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('district')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="latitude" class="form-label fw-medium">Latitude <span class="text-body-secondary fw-normal">(optional)</span></label>
                            <input id="latitude" name="latitude" type="number" step="0.0000001" min="-90" max="90"
                                   value="{{ old('latitude', $merchant->latitude) }}" class="form-control @error('latitude') is-invalid @enderror">
                            @error('latitude')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label for="longitude" class="form-label fw-medium">Longitude <span class="text-body-secondary fw-normal">(optional)</span></label>
                            <input id="longitude" name="longitude" type="number" step="0.0000001" min="-180" max="180"
                                   value="{{ old('longitude', $merchant->longitude) }}" class="form-control @error('longitude') is-invalid @enderror">
                            @error('longitude')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-2 mt-4">
                        <button class="btn btn-mdms" type="submit"><i class="bi bi-check-lg me-1"></i> Save profile</button>
                        <a href="{{ route('merchant.dashboard') }}" class="btn btn-outline-secondary">Back to dashboard</a>
                    </div>
                </div>
            </form>
        </div>
        <div class="col-xl-4">
            <div class="d-card">
                <div class="d-card-body">
                    <h2 class="d-card-title mb-3">Business status</h2>
                    <p><span class="st-badge bg-{{ $merchant->status->badge() }}-subtle text-{{ $merchant->status->badge() }}">{{ $merchant->status->label() }}</span></p>
                    <p class="small text-body-secondary mb-0">
                        Business type: <strong>{{ $merchant->shop_type->label() }}</strong>.
                        Approval status is managed by the admin team and cannot be changed here.
                    </p>
                </div>
            </div>
        </div>
    </div>
@endsection
