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
                                <label for="price" class="form-label fw-medium"><i class="bi bi-cash-coin" aria-hidden="true"></i>{{ __('Price') }} ({{ config('mdms.currency.code') }}) <span class="text-danger">*</span></label>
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

                <div class="d-card mt-4">
                    <div class="d-card-body">
                        <h2 class="d-card-title"><i class="bi bi-sliders" aria-hidden="true"></i>{{ __('Sizes and colors') }}</h2>
                        <p class="form-text mt-1 mb-0">{{ __('For clothes, shoes and the like. Tap the ones you have, or write your own with commas between them. Leave empty if there is nothing to choose.') }}</p>
                            <div class="mt-3">
                                <label for="sizes" class="form-label fw-medium"><i class="bi bi-rulers" aria-hidden="true"></i>{{ __('Sizes') }} <span class="text-body-secondary fw-normal">{{ __('(optional)') }}</span></label>
                                <input id="sizes" name="sizes" value="{{ old('sizes', implode(', ', $product->sizes ?? [])) }}" maxlength="600" autocomplete="off"
                                       class="form-control @error('sizes') is-invalid @enderror" placeholder="{{ __('e.g. S, M, L') }}">
                                @error('sizes') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                <div class="quick-picks" data-for="sizes">
                                    @foreach (\App\Support\ProductOptions::COMMON_SIZES as $pick)
                                        <button type="button" aria-pressed="false">{{ $pick }}</button>
                                    @endforeach
                                </div>
                            </div>
                            <div class="mt-3">
                                <label for="colors" class="form-label fw-medium"><i class="bi bi-palette" aria-hidden="true"></i>{{ __('Colors') }} <span class="text-body-secondary fw-normal">{{ __('(optional)') }}</span></label>
                                <input id="colors" name="colors" value="{{ old('colors', collect($product->colors)->map(fn ($color) => __($color))->join(', ')) }}" maxlength="600" autocomplete="off"
                                       class="form-control @error('colors') is-invalid @enderror" placeholder="{{ __('e.g. Black, White') }}">
                                @error('colors') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                <div class="quick-picks" data-for="colors">
                                    @foreach (array_keys(\App\Support\ProductOptions::COLORS) as $pick)
                                        <button type="button" aria-pressed="false">{{ __($pick) }}</button>
                                    @endforeach
                                </div>
                            </div>
                    </div>
                </div>

                <div class="d-card mt-4">
                    <div class="d-card-body">
                        <h2 class="d-card-title"><i class="bi bi-boxes" aria-hidden="true"></i>{{ __('Stock') }}</h2>
                        <div class="form-check form-switch mt-2">
                            <input class="form-check-input" type="checkbox" role="switch" id="track_stock" name="track_stock" value="1" @checked($errors->any() ? old('track_stock') : $product->stocks->isNotEmpty())>
                            <label class="form-check-label" for="track_stock">{{ __('Count what is left') }}</label>
                        </div>
                        <p class="form-text mb-0">{{ __('The number goes down with every order, and customers cannot buy what has run out. Leave off for food you make to order.') }}</p>
                        <div class="stock-grid" id="stock-grid" hidden></div>
                        @error('stock.*') <div class="text-danger small mt-2">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="d-card mb-3">
                    <div class="d-card-body">
                        <label for="image" class="form-label fw-medium"><i class="bi bi-image" aria-hidden="true"></i>{{ __('Main photo') }}</label>
                        <img id="image-preview" @if ($product->image) src="{{ asset('storage/'.$product->image) }}" @else hidden @endif
                             alt="{{ __('Current photo') }}" class="img-fluid rounded mb-2">
                        <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp"
                               class="form-control @error('image') is-invalid @enderror">
                        @error('image') <div class="invalid-feedback">{{ $message }}</div> @enderror

                        <label for="photos" class="form-label fw-medium mt-4 mb-1"><i class="bi bi-images" aria-hidden="true"></i>{{ __('More photos') }} <span class="text-body-secondary fw-normal">{{ __('(optional)') }}</span></label>
                        <p class="form-text mt-0 mb-2">{{ __('Up to :count. Show other sides and close-ups.', ['count' => \App\Models\Product::MAX_EXTRA_PHOTOS]) }}</p>
                        <div class="photo-grid" id="photo-grid">
                            @foreach ($photos as $photo)
                                <label class="photo-tile">
                                    <img src="{{ asset('storage/'.$photo->path) }}" alt="{{ __('Extra photo :number', ['number' => $loop->iteration]) }}">
                                    <input type="checkbox" name="remove_photos[]" value="{{ $photo->id }}" @checked(in_array((string) $photo->id, (array) old('remove_photos', [])))>
                                    <span><i class="bi bi-trash3" aria-hidden="true"></i> {{ __('Remove') }}</span>
                                </label>
                            @endforeach
                        </div>
                        <input id="photos" name="photos[]" type="file" multiple accept="image/jpeg,image/png,image/webp"
                               class="form-control @if ($errors->has('photos') || $errors->has('photos.*')) is-invalid @endif">
                        @if ($errors->has('photos') || $errors->has('photos.*'))
                            <div class="invalid-feedback">{{ $errors->first('photos') ?: $errors->first('photos.*') }}</div>
                        @endif
                        <div class="text-danger small mt-1" id="photo-limit" role="status" hidden>{{ __('A product can have up to :count extra photos.', ['count' => \App\Models\Product::MAX_EXTRA_PHOTOS]) }}</div>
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

@php
    $stockRows = $errors->any()
        ? array_values((array) old('stock', []))
        : $product->stocks->map(fn ($stock) => [
            'size' => $stock->size, 'color' => $stock->color === '' ? '' : __($stock->color),
            'quantity' => $stock->quantity, 'was' => $stock->quantity,
        ])->all();
@endphp

@push('scripts')
    <script>
        /* One number per size and color, rebuilt as the merchant changes the lists above. */
        (function () {
            var toggle = document.getElementById('track_stock');
            var grid = document.getElementById('stock-grid');
            var sizes = document.getElementById('sizes');
            var colors = document.getElementById('colors');
            var known = {};

            function key(size, color) { return (size + '|' + color).toLowerCase(); }
            function list(input) {
                var seen = {};
                var values = input.value.split(',').map(function (v) { return v.trim().replace(/\s+/g, ' '); }).filter(function (v) {
                    var repeated = seen[v.toLowerCase()];
                    seen[v.toLowerCase()] = true;
                    return v && !repeated;
                });
                return values.length ? values : [''];
            }
            function field(type, index, name, value) {
                var input = document.createElement('input');
                input.type = type;
                input.name = 'stock[' + index + '][' + name + ']';
                input.value = value ?? '';
                return input;
            }
            function paint() {
                grid.hidden = !toggle.checked;
                grid.replaceChildren();
                if (!toggle.checked) { return; }
                var index = 0;
                list(colors).forEach(function (color) {
                    list(sizes).forEach(function (size) {
                        var row = known[key(size, color)] ??= { quantity: '', was: '' };
                        var label = document.createElement('label');
                        var text = document.createElement('span');
                        var number = field('number', index, 'quantity', row.quantity);
                        text.textContent = [color, size].filter(Boolean).join(', ') || @json(__('How many are left'));
                        number.min = 0;
                        number.max = 99999;
                        number.placeholder = '0';
                        number.inputMode = 'numeric';
                        number.className = 'form-control';
                        number.addEventListener('input', function () { row.quantity = number.value; });
                        label.append(text, number, field('hidden', index, 'size', size), field('hidden', index, 'color', color), field('hidden', index, 'was', row.was));
                        grid.append(label);
                        index++;
                    });
                });
            }

            @json($stockRows).forEach(function (row) { known[key(row.size ?? '', row.color ?? '')] = { quantity: row.quantity, was: row.was }; });
            [sizes, colors].forEach(function (input) { input.addEventListener('input', paint); });
            toggle.addEventListener('change', paint);
            paint();
        })();

        /* Quick picks add or remove a value in the comma-separated field above them. */
        document.querySelectorAll('.quick-picks').forEach(function (picks) {
            var input = document.getElementById(picks.dataset.for);
            function values() { return input.value.split(',').map(function (v) { return v.trim(); }).filter(Boolean); }
            function same(a) { return function (b) { return a.toLowerCase() === b.toLowerCase(); }; }
            function paint() {
                picks.querySelectorAll('button').forEach(function (button) {
                    button.setAttribute('aria-pressed', values().some(same(button.textContent)));
                });
            }
            picks.addEventListener('click', function (event) {
                var button = event.target.closest('button');
                if (!button) { return; }
                var matches = same(button.textContent);
                var current = values();
                input.value = (current.some(matches) ? current.filter(function (v) { return !matches(v); }) : current.concat(button.textContent)).join(', ');
                input.dispatchEvent(new Event('input'));
            });
            input.addEventListener('input', paint);
            paint();
        });

        (function () {
            var main = document.getElementById('image');
            var preview = document.getElementById('image-preview');
            var extra = document.getElementById('photos');
            var grid = document.getElementById('photo-grid');
            var limit = document.getElementById('photo-limit');
            var submit = main.form.querySelector('[type="submit"]');
            var max = {{ \App\Models\Product::MAX_EXTRA_PHOTOS }};
            var picked = [];

            /* Phone photos are often above the 2 MB limit, so large ones are made smaller before upload. */
            async function shrink(file) {
                if (file.size < 1000000) { return file; }
                try {
                    var bitmap = await createImageBitmap(file);
                    var scale = Math.min(1, 1600 / Math.max(bitmap.width, bitmap.height));
                    var canvas = document.createElement('canvas');
                    canvas.width = Math.round(bitmap.width * scale);
                    canvas.height = Math.round(bitmap.height * scale);
                    var context = canvas.getContext('2d');
                    context.fillStyle = '#fff';
                    context.fillRect(0, 0, canvas.width, canvas.height);
                    context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
                    var blob = await new Promise(function (done) { canvas.toBlob(done, 'image/jpeg', 0.85); });
                    return blob && blob.size < file.size ? new File([blob], file.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' }) : file;
                } catch (error) {
                    return file;
                }
            }
            function put(input, files) {
                var transfer = new DataTransfer();
                files.forEach(function (file) { transfer.items.add(file); });
                input.files = transfer.files;
            }
            function room() { return max - grid.querySelectorAll('[name="remove_photos[]"]:not(:checked)').length; }
            function paint() {
                grid.querySelectorAll('.is-new').forEach(function (tile) {
                    URL.revokeObjectURL(tile.querySelector('img').src);
                    tile.remove();
                });
                picked.forEach(function (file, index) {
                    var tile = document.createElement('button');
                    tile.type = 'button';
                    tile.className = 'photo-tile is-new';
                    tile.innerHTML = '<img alt=""><span><i class="bi bi-x-lg" aria-hidden="true"></i> {{ __('Remove') }}</span>';
                    tile.querySelector('img').src = URL.createObjectURL(file);
                    tile.addEventListener('click', function () { picked.splice(index, 1); paint(); });
                    grid.append(tile);
                });
                put(extra, picked);
                limit.hidden = picked.length <= room();
            }

            main.addEventListener('change', async function () {
                if (!main.files[0]) { return; }
                submit.disabled = true;
                var file = await shrink(main.files[0]);
                put(main, [file]);
                preview.src = URL.createObjectURL(file);
                preview.hidden = false;
                submit.disabled = false;
            });
            extra.addEventListener('change', async function () {
                submit.disabled = true;
                var added = await Promise.all(Array.from(extra.files).map(shrink));
                var tooMany = picked.length + added.length > room();
                picked = picked.concat(added).slice(0, Math.max(0, room()));
                paint();
                limit.hidden = !tooMany;
                submit.disabled = false;
            });
            grid.addEventListener('change', function () { limit.hidden = picked.length <= room(); });
        })();
    </script>
@endpush
