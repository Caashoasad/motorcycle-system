@extends('layouts.dashboard')

@section('title', $product->exists ? __('Edit product') : __('Add product'))

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('merchant.products.index') }}">{{ __('Products') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $product->exists ? $product->product_name : __('Add product') }}</li>
@endsection

@section('content')
    <h1 class="page-title mb-4"><i class="bi bi-box-seam page-ico" aria-hidden="true"></i>{{ $product->exists ? __('Edit product') : __('Add product') }}</h1>

    <form method="POST" enctype="multipart/form-data"
          action="{{ $product->exists ? route('merchant.products.update', $product) : route('merchant.products.store') }}">
        @csrf
        @if ($product->exists) @method('PUT') @endif

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="d-card">
                    <div class="d-card-body">
                        <div class="mb-3">
                            <label for="product_name" class="form-label fw-medium"><i class="bi bi-box-seam" aria-hidden="true"></i>{{ __('Product name') }} <span class="text-danger">*</span></label>
                            <input id="product_name" name="product_name" maxlength="150" required
                                   value="{{ old('product_name', $product->product_name) }}"
                                   class="form-control @error('product_name') is-invalid @enderror" placeholder="{{ __('e.g. Chicken Suqaar with rice') }}">
                            @error('product_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="price" class="form-label fw-medium"><i class="bi bi-cash-coin" aria-hidden="true"></i><i class="bi bi-cash-coin" aria-hidden="true"></i>{{ __('Price') }} ({{ config('mdms.currency.code') }}) <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text">{{ config('mdms.currency.symbol') }}</span>
                                    <input id="price" name="price" type="number" step="0.01" min="0" required
                                           value="{{ old('price', $product->price) }}" class="form-control @error('price') is-invalid @enderror">
                                    @error('price') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label for="category_id" class="form-label fw-medium"><i class="bi bi-tags" aria-hidden="true"></i>{{ __('Category') }}</label>
                                <select id="category_id" name="category_id" class="form-select @error('category_id') is-invalid @enderror">
                                    <option value="">{{ __('No category') }}</option>
                                    @foreach ($categories as $c)
                                        <option value="{{ $c->id }}" @selected((string) old('category_id', $product->category_id) === (string) $c->id)>{{ $c->category_name }}</option>
                                    @endforeach
                                </select>
                                @error('category_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                @if ($categories->isEmpty())
                                    <div class="form-text">{{ __('No categories yet. An admin can add them.') }}</div>
                                @endif
                            </div>
                        </div>
                        <div>
                            <label for="description" class="form-label fw-medium"><i class="bi bi-text-left" aria-hidden="true"></i>{{ __('Description') }} <span class="text-body-secondary fw-normal">{{ __('(optional)') }}</span></label>
                            <textarea id="description" name="description" rows="3" maxlength="2000"
                                      class="form-control @error('description') is-invalid @enderror">{{ old('description', $product->description) }}</textarea>
                            @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="d-card mb-3">
                    <div class="d-card-body">
                        <label for="image" class="form-label fw-medium"><i class="bi bi-image" aria-hidden="true"></i>{{ __('Photo') }} <span class="text-body-secondary fw-normal">{{ __('(JPG/PNG/WebP, max 2 MB)') }}</span></label>
                        @if ($product->image)
                            <img src="{{ asset('storage/'.$product->image) }}" alt="{{ __('Current photo') }}" class="img-fluid rounded mb-2 d-block">
                        @endif
                        <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp"
                               class="form-control @error('image') is-invalid @enderror">
                        @error('image') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>
                <div class="d-card mb-3">
                    <div class="d-card-body">
                        <span class="form-label fw-medium d-block mb-2"><i class="bi bi-toggle-on" aria-hidden="true"></i>{{ __('Availability') }}</span>
                        @foreach (['available' => __('Available to order'), 'unavailable' => __('Unavailable (hidden)')] as $v => $l)
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="availability" id="av-{{ $v }}" value="{{ $v }}"
                                       @checked(old('availability', $product->availability) === $v)>
                                <label class="form-check-label" for="av-{{ $v }}">{{ $l }}</label>
                            </div>
                        @endforeach
                    </div>
                </div>
                <button type="submit" class="btn btn-mdms btn-lg w-100"><i class="bi bi-check-lg me-1"></i> {{ $product->exists ? __('Save changes') : __('Add product') }}</button>
                <a href="{{ route('merchant.products.index') }}" class="btn btn-link w-100 mt-1"><i class="bi bi-x-lg" aria-hidden="true"></i> {{ __('Cancel') }}</a>
            </div>
        </div>
    </form>
@endsection
