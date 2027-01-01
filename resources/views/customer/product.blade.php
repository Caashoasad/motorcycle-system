@extends('layouts.customer')

@section('title', $product->product_name)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('customer.merchants.show', $merchant) }}">{{ $merchant->shop_name }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $product->product_name }}</li>
@endsection

@php
    $cur = config('mdms.currency.symbol');
    $maxQty = \App\Services\Ordering\Cart::MAX_QTY;
    $gallery = $product->photos->pluck('path')->prepend($product->image)->filter()->values();
@endphp

@section('content')
    <div class="product">
        <div class="product-media">
            @if ($gallery->count() > 1)
                <div class="gallery">
                    <div class="gallery-track" id="gallery" tabindex="0" role="region" aria-label="{{ __('Product photos') }}">
                        @foreach ($gallery as $path)
                            <div class="product-photo"><img src="{{ asset('storage/'.$path) }}" alt="{{ $product->product_name }}, {{ __('photo :number of :total', ['number' => $loop->iteration, 'total' => $loop->count]) }}" @if (! $loop->first) loading="lazy" @endif></div>
                        @endforeach
                    </div>
                    <span class="gallery-count" id="gallery-count" aria-hidden="true">1/{{ $gallery->count() }}</span>
                </div>
                <div class="gallery-thumbs" id="gallery-thumbs">
                    @foreach ($gallery as $path)
                        <button type="button" aria-label="{{ __('Show photo :number', ['number' => $loop->iteration]) }}" @if ($loop->first) aria-current="true" @endif><img src="{{ asset('storage/'.$path) }}" alt=""></button>
                    @endforeach
                </div>
            @else
                <div class="product-photo">
                    @if ($gallery->isNotEmpty())
                        <img src="{{ asset('storage/'.$gallery->first()) }}" alt="{{ $product->product_name }}">
                    @else
                        <i class="bi {{ $merchant->shop_type->icon() }}" aria-hidden="true"></i>
                    @endif
                </div>
            @endif
        </div>

        <div class="product-info">
            <h1>{{ $product->product_name }}</h1>
            @if ($product->category)
                <p class="text-body-secondary mb-0"><i class="bi bi-tag me-1" aria-hidden="true"></i>{{ __($product->category->category_name) }}</p>
            @endif
            <p class="product-price">{{ $cur }}{{ number_format((float) $product->price, 2) }}</p>

            @if ($product->description)
                <p class="product-text">{{ $product->description }}</p>
            @endif

            @if ($product->isOrderable() && $product->isSoldOut())
                <div class="alert alert-warning mb-0"><i class="bi bi-x-octagon me-1" aria-hidden="true"></i> {{ __('Sold out') }}</div>
            @elseif ($product->isOrderable())
                @if ($otherCart)
                    <div class="alert alert-warning small" role="status"><i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i> {{ __('Your cart has items from :shop. Adding from this shop will start a new cart.', ['shop' => $otherCart->shop_name]) }}</div>
                @endif
                <form method="POST" action="{{ route('customer.cart.add', $product) }}" id="buy-form" data-price="{{ $product->price }}"
                      data-stock="{{ $product->stocks->map->only(['size', 'color', 'quantity'])->toJson() }}">
                    @csrf
                    @if ($product->colors)
                        <fieldset class="options">
                            <legend>{{ __('Color') }}</legend>
                            <div>
                                @foreach ($product->colors as $color)
                                    <label><input type="radio" name="color" value="{{ $color }}" required @checked(old('color', count($product->colors) === 1 ? $color : null) === $color)><span>@isset(\App\Support\ProductOptions::COLORS[$color])<i style="background: {{ \App\Support\ProductOptions::COLORS[$color] }}" aria-hidden="true"></i>@endisset{{ __($color) }}</span></label>
                                @endforeach
                            </div>
                            @error('color') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                        </fieldset>
                    @endif
                    @if ($product->sizes)
                        <fieldset class="options">
                            <legend>{{ __('Size') }}</legend>
                            <div>
                                @foreach ($product->sizes as $size)
                                    <label><input type="radio" name="size" value="{{ $size }}" required @checked(old('size', count($product->sizes) === 1 ? $size : null) === $size)><span>{{ $size }}</span></label>
                                @endforeach
                            </div>
                            @error('size') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                        </fieldset>
                    @endif
                    <div class="product-qty">
                        <label for="quantity">{{ __('Quantity') }}</label>
                        <div class="stepper">
                            <button type="button" data-step="-1" aria-label="{{ __('One less :product', ['product' => $product->product_name]) }}"><i class="bi bi-dash-lg" aria-hidden="true"></i></button>
                            <input id="quantity" name="quantity" type="number" inputmode="numeric" min="1" max="{{ $maxQty }}" value="1" required>
                            <button type="button" data-step="1" aria-label="{{ __('One more :product', ['product' => $product->product_name]) }}"><i class="bi bi-plus-lg" aria-hidden="true"></i></button>
                        </div>
                        <strong id="line-total" aria-live="polite">{{ $cur }}{{ number_format((float) $product->price, 2) }}</strong>
                    </div>
                    <p class="stock-note" id="stock-note" role="status" hidden></p>
                    @error('quantity') <div class="text-danger small mb-2">{{ $message }}</div> @enderror
                    <div class="product-buttons">
                        <button class="btn btn-lg btn-outline-secondary" type="submit"><i class="bi bi-bag-plus me-1" aria-hidden="true"></i> {{ __('Add to cart') }}</button>
                        <button class="btn btn-lg btn-mdms" type="submit" name="buy_now" value="1"><i class="bi bi-lightning-charge-fill me-1" aria-hidden="true"></i> {{ __('Buy now') }}</button>
                    </div>
                </form>
                @if ($inCart)
                    <p class="mt-3 mb-0"><i class="bi bi-bag-check me-1 text-mdms-orange" aria-hidden="true"></i>{{ __('In your cart: :count.', ['count' => $inCart]) }} <a href="{{ route('customer.checkout') }}">{{ __('Checkout') }}</a></p>
                @endif
            @else
                <div class="alert alert-warning mb-0"><i class="bi bi-slash-circle me-1" aria-hidden="true"></i> {{ __('Not for sale right now') }}</div>
            @endif

            <div class="product-facts">
                <div>
                    <i class="bi bi-shop" aria-hidden="true"></i>
                    <span><a href="{{ route('customer.merchants.show', $merchant) }}" class="fw-semibold">{{ $merchant->shop_name }}</a>
                        @if ($ratingCount)
                            <span class="text-nowrap ms-1"><i class="bi bi-star-fill text-mdms-orange small" aria-hidden="true"></i> {{ number_format((float) $rating, 1) }} <span class="text-body-secondary">({{ trans_choice(':count rating|:count ratings', $ratingCount) }})</span></span>
                        @endif
                        <small>{{ $merchant->address }}</small></span>
                </div>
                <div>
                    <i class="bi bi-scooter" aria-hidden="true"></i>
                    <span>{{ __('Delivery from :price', ['price' => $cur.number_format($baseFee, 2)]) }}
                        <small>{{ __('The final fee depends on the distance to your address.') }}</small></span>
                </div>
            </div>
        </div>
    </div>

    @if ($others->isNotEmpty())
        <div class="section-head">
            <h2><i class="bi bi-grid" aria-hidden="true"></i>{{ __('More from :shop', ['shop' => $merchant->shop_name]) }}</h2>
            <a href="{{ route('customer.merchants.show', $merchant) }}">{{ __('View all') }}</a>
        </div>
        <div class="dishes dishes-4">
            @foreach ($others as $other)
                @include('customer.partials.product-card', ['product' => $other->setRelation('merchant', $merchant)])
            @endforeach
        </div>
    @endif
@endsection

@push('scripts')
    <script>
        (function () {
            var track = document.getElementById('gallery');
            if (!track) { return; }
            var thumbs = Array.from(document.getElementById('gallery-thumbs').children);
            var count = document.getElementById('gallery-count');

            thumbs.forEach(function (thumb, index) {
                thumb.addEventListener('click', function () { track.scrollTo({ left: index * track.clientWidth }); });
            });
            track.addEventListener('scroll', function () {
                var current = Math.round(track.scrollLeft / track.clientWidth);
                count.textContent = (current + 1) + '/' + thumbs.length;
                thumbs.forEach(function (thumb, index) { thumb.toggleAttribute('aria-current', index === current); if (index === current) { thumb.setAttribute('aria-current', 'true'); } });
            }, { passive: true });
        })();

        (function () {
            var form = document.getElementById('buy-form');
            if (!form) { return; }
            var input = document.getElementById('quantity');
            var total = document.getElementById('line-total');
            var currency = @json($cur);
            var stock = JSON.parse(form.dataset.stock);
            var note = document.getElementById('stock-note');
            var most = +input.max;

            function chosen(name) { var radio = form.querySelector('[name="' + name + '"]:checked'); return radio ? radio.value : null; }
            /* Left of this choice; null for a part not chosen yet counts every option. */
            function left(size, color) {
                return stock.reduce(function (sum, row) {
                    return sum + ((size === null || row.size === size) && (color === null || row.color === color) ? row.quantity : 0);
                }, 0);
            }
            function paintStock() {
                if (!stock.length) { return; }
                var size = chosen('size'), color = chosen('color');
                form.querySelectorAll('[name="size"]').forEach(function (radio) { radio.parentElement.classList.toggle('is-out', left(radio.value, color) === 0); });
                form.querySelectorAll('[name="color"]').forEach(function (radio) { radio.parentElement.classList.toggle('is-out', left(null, radio.value) === 0); });
                var complete = ['size', 'color'].every(function (name) { return !form.querySelector('[name="' + name + '"]') || chosen(name) !== null; });
                var count = left(size, color);
                input.max = complete ? Math.max(1, Math.min(most, count)) : most;
                input.value = quantity();
                form.querySelectorAll('[type="submit"]').forEach(function (button) { button.disabled = complete && count === 0; });
                note.hidden = !complete || count > 5;
                note.textContent = count === 0 ? @json(__('This choice is sold out. Try another.')) : @json(__('Only :count left.')).replace(':count', count);
            }

            function quantity() { return Math.min(+input.max, Math.max(1, parseInt(input.value, 10) || 1)); }
            function paint() {
                total.textContent = currency + (quantity() * form.dataset.price).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                form.querySelector('[data-step="-1"]').disabled = quantity() <= 1;
                form.querySelector('[data-step="1"]').disabled = quantity() >= +input.max;
            }
            form.querySelectorAll('[data-step]').forEach(function (button) {
                button.addEventListener('click', function () { input.value = quantity() + Number(button.dataset.step); paint(); });
            });
            input.addEventListener('input', paint);
            input.addEventListener('change', function () { input.value = quantity(); paint(); });
            form.addEventListener('change', function (event) { if (event.target.type === 'radio') { paintStock(); paint(); } });
            paintStock();
            paint();
        })();
    </script>
@endpush
