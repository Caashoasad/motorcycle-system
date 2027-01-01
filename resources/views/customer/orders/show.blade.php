@extends('layouts.customer')

@section('title', __('Order :order', ['order' => $order->order_number]))

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('customer.orders.index') }}">{{ __('My orders') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $order->order_number }}</li>
@endsection

@php
    $cur = config('mdms.currency.symbol');
    $money = fn ($amount) => $cur.number_format((float) $amount, 2);
    $time = fn ($date) => $date?->translatedFormat('j M Y, H:i');
    $payment = $order->payments->sortByDesc('id')->first();
    $delivery = $order->delivery;
    $driver = $delivery?->driver;
    $itemCount = $order->items->sum('quantity');
    $cancelSeconds = $order->cancelSecondsLeft();
    $shopOpen = $order->merchant?->status === \App\Enums\ApprovalStatus::Approved;
    $lastUpdate = $order->statusHistory->last()?->created_at ?? $order->created_at;
    $mapLink = fn ($lat, $lng) => ($lat && $lng) ? "https://www.openstreetmap.org/?mlat={$lat}&mlon={$lng}#map=17/{$lat}/{$lng}" : null;
    $facts = array_filter([
        ['bi-grid', __('Service'), $order->order_type->label()],
        ['bi-calendar-event', __('Ordered on'), $time($order->created_at)],
        ['bi-credit-card', __('Payment method'), $payment?->payment_method->label()],
        ['bi-check-circle', __('Paid on'), $time($payment?->paid_at)],
        ['bi-hash', __('Payment reference'), $payment?->transaction_reference],
        ['bi-signpost-split', __('Distance'), $delivery?->distance_km ? $delivery->distance_km.' km' : null],
        ['bi-box-arrow-up', __('Collected on'), $time($delivery?->picked_up_at)],
        ['bi-check2-all', __('Delivered on'), $time($order->delivered_at ?? $delivery?->delivered_at)],
        ['bi-x-circle', __('Cancelled on'), $time($order->cancelled_at)],
        ['bi-chat-left-text', __('Your note'), $order->notes],
    ], fn (array $fact) => filled($fact[2]));
@endphp

@section('content')
    {{-- ================= Where the order is now ================= --}}
    <section class="d-card order-now order-now-{{ $order->status->badge() }}">
        <div class="order-now-head">
            <span class="order-now-ico"><i class="bi {{ $order->status->icon() }}" aria-hidden="true"></i></span>
            <div class="min-w-0">
                <h1>{{ $order->status->label() }}</h1>
                <p>{{ $order->status->customerMessage((bool) $order->merchant_id) }}
                    @if ($order->cancellation_reason) {{ \App\Support\StoredText::translate($order->cancellation_reason) }} @endif</p>
                <small>{{ __('Updated :time', ['time' => $lastUpdate->diffForHumans()]) }}</small>
            </div>
        </div>
        @if ($order->status->value !== 'cancelled')
            @include('customer.partials.journey')
        @endif
    </section>

    @foreach (['cancel', 'review', 'reorder'] as $key)
        @error($key) <div class="alert alert-danger"><i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i> {{ $message }}</div> @enderror
    @endforeach

    <div class="row g-4">
        <div class="col-lg-7">
            {{-- Live map: from the moment a driver accepts the job --}}
            @if ($order->delivery?->driver_id && in_array($order->delivery->delivery_status->value, ['accepted', 'picked_up', 'on_the_way', 'delivered'], true))
                <div class="d-card mb-4 overflow-hidden">
                    <div class="d-card-head pb-3"><h2 class="d-card-title"><i class="bi bi-map" aria-hidden="true"></i>{{ $order->status->isFinal() ? __('Delivery route') : __('Track your driver') }}</h2></div>
                    <div class="track-map" data-track-url="{{ route('customer.orders.tracking', $order) }}" data-status-target="#trackStatus"
                         role="img" aria-label="{{ __('Map showing the driver, the pickup point and your address') }}"></div>
                    <div class="px-4 py-3 text-body-secondary" id="trackStatus" aria-live="polite">{{ __('Loading map…') }}</div>
                </div>
                @include('partials.map-assets')
            @endif

            {{-- ================= What was ordered ================= --}}
            @if ($order->items->isNotEmpty())
                <section class="d-card mb-4">
                    <div class="d-card-head pb-3">
                        <h2 class="d-card-title min-w-0">
                            <i class="bi bi-shop" aria-hidden="true"></i>@if ($shopOpen)<a href="{{ route('customer.merchants.show', $order->merchant) }}" class="text-reset">{{ $order->merchant->shop_name }}</a>@else{{ $order->merchant?->shop_name ?? __('Shop') }}@endif
                        </h2>
                        <span class="ms-auto small text-body-secondary text-nowrap">{{ trans_choice(':count item|:count items', $itemCount) }}</span>
                    </div>
                    @foreach ($order->items as $item)
                        <div class="order-item">
                            @include('customer.partials.item-photo')
                            <div class="order-item-text">
                                <h3>@if ($shopOpen && $item->product?->isOrderable())<a href="{{ route('customer.products.show', $item->product_id) }}" class="text-reset">{{ $item->product_name }}</a>@else{{ $item->product_name }}@endif</h3>
                                @if ($item->optionsLabel())
                                    <div class="fw-medium">{{ $item->optionsLabel() }}</div>
                                @endif
                                @if ($item->product?->category)
                                    <div class="small text-body-secondary"><i class="bi bi-tag me-1" aria-hidden="true"></i>{{ __($item->product->category->category_name) }}</div>
                                @endif
                                @if ($item->product?->description)
                                    <p>{{ $item->product->description }}</p>
                                @endif
                                <div class="order-item-price"><span>{{ $money($item->unit_price) }} × {{ $item->quantity }}</span><strong>{{ $money($item->subtotal) }}</strong></div>
                                @if ($shopOpen && $item->product?->isOrderable() && $item->product->stockFor($item->size, $item->color) === 0)
                                    <span class="small text-body-secondary">{{ __('Sold out') }}</span>
                                @elseif ($shopOpen && $item->product?->isOrderable() && ! $item->product->offers($item->size, $item->color))
                                    <a href="{{ route('customer.products.show', $item->product_id) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-sliders me-1" aria-hidden="true"></i>{{ __('Choose') }}</a>
                                @elseif ($shopOpen && $item->product?->isOrderable())
                                    <form method="POST" action="{{ route('customer.cart.add', $item->product_id) }}">
                                        @csrf
                                        <input type="hidden" name="size" value="{{ $item->size }}">
                                        <input type="hidden" name="color" value="{{ $item->color }}">
                                        <button class="btn btn-sm btn-outline-secondary" type="submit" aria-label="{{ __('Add :product to cart', ['product' => $item->product_name]) }}"><i class="bi bi-bag-plus me-1" aria-hidden="true"></i>{{ __('Add to cart') }}</button>
                                    </form>
                                @else
                                    <span class="small text-body-secondary">{{ __('Not for sale right now') }}</span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </section>
            @endif

            {{-- ================= Addresses ================= --}}
            <section class="d-card mb-4">
                <div class="d-card-body order-stops">
                    @foreach ([
                        ['bi-box-arrow-up', __('Pickup'), $order->pickup_address, $order->pickup_district, $order->pickup_contact_name, $order->pickup_contact_phone, $mapLink($order->pickup_latitude, $order->pickup_longitude)],
                        ['bi-geo-alt', __('Deliver to'), $order->delivery_address, $order->delivery_district, $order->delivery_contact_name, $order->delivery_contact_phone, $mapLink($order->delivery_latitude, $order->delivery_longitude)],
                    ] as [$icon, $label, $address, $district, $name, $phone, $map])
                        <div class="order-stop">
                            <span class="kpi-ico"><i class="bi {{ $icon }}" aria-hidden="true"></i></span>
                            <div class="min-w-0">
                                <h2 class="small text-body-secondary fw-normal mb-1">{{ $label }}</h2>
                                @if ($name || $phone)
                                    <div class="fw-semibold">{{ $name }} @if ($phone)<a href="tel:{{ $phone }}" class="fw-normal text-nowrap ms-1">{{ $phone }}</a>@endif</div>
                                @endif
                                <div>{{ $address }}@if ($district), {{ $district->label() }}@endif</div>
                                @if ($map)
                                    <a href="{{ $map }}" target="_blank" rel="noopener" class="small"><i class="bi bi-map me-1" aria-hidden="true"></i>{{ __('View on map') }}</a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>

        </div>

        <div class="col-lg-5">
            {{-- Driver --}}
            @if ($driver)
                <div class="d-card mb-4">
                    <div class="d-card-body d-flex align-items-center gap-3">
                        <span class="driver-photo" aria-hidden="true">{{ mb_strtoupper(mb_substr($driver->full_name, 0, 1)) }}</span>
                        <div class="flex-grow-1 min-w-0">
                            <div class="small text-body-secondary"><i class="bi bi-scooter me-1" aria-hidden="true"></i>{{ __('Your driver') }}</div>
                            <div class="fw-semibold text-truncate">{{ $driver->full_name }}</div>
                        </div>
                        <a href="tel:{{ $driver->phone }}" class="btn btn-navy"><i class="bi bi-telephone-fill me-1" aria-hidden="true"></i> {{ __('Call') }}</a>
                    </div>
                </div>
            @endif

            {{-- Rate --}}
            @if ($order->status->value === 'delivered')
                <div class="d-card mb-4">
                    <div class="d-card-body">
                        <h2 class="d-card-title mb-3"><i class="bi bi-star" aria-hidden="true"></i>{{ $order->review ? __('Your rating') : __('How was it?') }}</h2>
                        @if ($order->review)
                            @foreach (['driver_rating' => __('Driver'), 'merchant_rating' => __('Shop')] as $field => $label)
                                @if ($order->review->$field)
                                    <div class="d-flex justify-content-between mb-1">
                                        <span>{{ $label }}</span>
                                        <span class="text-mdms-orange" role="img" aria-label="{{ __(':count out of 5', ['count' => $order->review->$field]) }}">
                                            @for ($i = 1; $i <= 5; $i++)<i class="bi {{ $i <= $order->review->$field ? 'bi-star-fill' : 'bi-star' }}"></i>@endfor
                                        </span>
                                    </div>
                                @endif
                            @endforeach
                            @if ($order->review->comment)<p class="text-body-secondary mt-2 mb-0">“{{ $order->review->comment }}”</p>@endif
                        @else
                            <form method="POST" action="{{ route('customer.orders.review', $order) }}">
                                @csrf
                                @foreach (array_filter(['driver_rating' => $order->delivery?->driver_id ? __('Driver') : null, 'merchant_rating' => $order->merchant_id ? __('Shop') : null]) as $field => $label)
                                    <fieldset class="mb-3">
                                        <legend class="form-label fs-6 mb-1">{{ $label }}</legend>
                                        <div class="star-input">
                                            @for ($i = 5; $i >= 1; $i--)
                                                <input type="radio" id="{{ $field }}-{{ $i }}" name="{{ $field }}" value="{{ $i }}" @checked((int) old($field) === $i)>
                                                <label for="{{ $field }}-{{ $i }}"><i class="bi bi-star-fill"></i><span class="visually-hidden">{{ __(':count out of 5', ['count' => $i]) }}</span></label>
                                            @endfor
                                        </div>
                                        @error($field) <div class="text-danger small">{{ $message }}</div> @enderror
                                    </fieldset>
                                @endforeach
                                <textarea name="comment" rows="2" maxlength="1000" class="form-control mb-3" placeholder="{{ __('Anything to add? (optional)') }}" aria-label="{{ __('Comment') }}">{{ old('comment') }}</textarea>
                                <button class="btn btn-mdms w-100" type="submit"><i class="bi bi-send me-1" aria-hidden="true"></i> {{ __('Send rating') }}</button>
                            </form>
                        @endif
                    </div>
                </div>
            @endif

            {{-- ================= Price ================= --}}
            <section class="d-card mb-4">
                <div class="d-card-body">
                    <h2 class="d-card-title mb-3"><i class="bi bi-cash-stack" aria-hidden="true"></i>{{ __('Price') }}</h2>
                    <dl class="totals">
                        @if ($itemCount)
                            <div><dt>{{ __('Items') }} ({{ $itemCount }})</dt><dd>{{ $money($order->subtotal) }}</dd></div>
                        @endif
                        <div><dt>{{ __('Delivery fee') }}</dt><dd>{{ $money($order->delivery_fee) }}</dd></div>
                        <div class="grand"><dt>{{ __('Total') }}</dt><dd>{{ $money($order->total_amount) }}</dd></div>
                    </dl>
                    @if ($payment)
                        <div class="d-flex justify-content-between align-items-center mt-3">
                            <span><i class="bi {{ $payment->payment_method->icon() }} me-2 text-mdms-orange" aria-hidden="true"></i>{{ $payment->payment_method->label() }}</span>
                            @include('partials.status-badge', ['status' => $payment->payment_status])
                        </div>
                    @endif
                </div>
            </section>

            {{-- Actions --}}
            <div class="d-grid gap-2 mb-4">
                @if ($order->items->isNotEmpty())
                    <form method="POST" action="{{ route('customer.orders.reorder', $order) }}">
                        @csrf
                        <button class="btn btn-mdms w-100" type="submit"><i class="bi bi-arrow-repeat me-1" aria-hidden="true"></i> {{ __('Order again') }}</button>
                    </form>
                @endif
                <a href="{{ route('support.index', ['order' => $order->order_number]) }}" class="btn btn-outline-secondary"><i class="bi bi-headset me-1" aria-hidden="true"></i> {{ __('Get help with this order') }}</a>
                @if ($order->status->value === 'pending')
                    <p class="small text-body-secondary text-center mb-0 mt-2" id="cancel-closed" role="status" @if ($cancelSeconds) hidden @endif>{{ __('The time to cancel this order has passed. Please contact support.') }}</p>
                @endif
                @if ($cancelSeconds)
                    <div id="cancel-open" class="d-grid" data-seconds="{{ $cancelSeconds }}">
                    <p class="small text-body-secondary text-center mb-0 mt-2"><i class="bi bi-stopwatch me-1" aria-hidden="true"></i>{{ __('Time left to cancel:') }} <strong class="text-body" id="cancel-clock" style="font-variant-numeric: tabular-nums">{{ sprintf('%d:%02d', intdiv($cancelSeconds, 60), $cancelSeconds % 60) }}</strong></p>
                    <button class="btn btn-link text-danger" type="button" data-bs-toggle="collapse" data-bs-target="#cancelBox" aria-expanded="false" aria-controls="cancelBox"><i class="bi bi-x-circle me-1" aria-hidden="true"></i> {{ __('Cancel order') }}</button>
                    <div class="collapse" id="cancelBox">
                        <form method="POST" action="{{ route('customer.orders.cancel', $order) }}" class="d-card p-3">
                            @csrf @method('PATCH')
                            <label for="cancel-reason" class="form-label"><i class="bi bi-chat-left-text" aria-hidden="true"></i>{{ __('Why are you cancelling? (optional)') }}</label>
                            <input id="cancel-reason" name="reason" maxlength="500" class="form-control mb-2" placeholder="{{ __('Ordered by mistake') }}">
                            <button class="btn btn-danger w-100" type="submit"><i class="bi bi-x-circle me-1" aria-hidden="true"></i> {{ __('Yes, cancel this order') }}</button>
                        </form>
                    </div>
                    </div>
                @endif
            </div>

            {{-- ================= Order details ================= --}}
            <section class="d-card mb-4">
                <div class="d-card-body">
                    <h2 class="d-card-title mb-3"><i class="bi bi-receipt" aria-hidden="true"></i>{{ __('Order details') }}</h2>
                    <dl class="order-facts">
                        <div>
                            <dt><i class="bi bi-upc-scan" aria-hidden="true"></i>{{ __('Order number') }}</dt>
                            <dd class="text-nowrap">{{ $order->order_number }}
                                <button type="button" class="copy-btn" data-copy="{{ $order->order_number }}" aria-label="{{ __('Copy order number') }}"><i class="bi bi-copy" aria-hidden="true"></i></button>
                            </dd>
                        </div>
                        @foreach ($facts as [$icon, $label, $value])
                            <div><dt><i class="bi {{ $icon }}" aria-hidden="true"></i>{{ $label }}</dt><dd>{{ $value }}</dd></div>
                        @endforeach
                    </dl>
                </div>
            </section>

            <div class="d-card">
                <div class="d-card-body">
                    <h2 class="d-card-title mb-3"><i class="bi bi-clock-history" aria-hidden="true"></i>{{ __('History') }}</h2>
                    <ul class="timeline timeline-ico">
                        @foreach ($order->statusHistory->sortByDesc('created_at') as $h)
                            <li>
                                <i class="bi {{ \App\Enums\OrderStatus::tryFrom($h->status)?->icon() ?? ['driver_assigned' => 'bi-person-check', 'driver_accepted' => 'bi-hand-thumbs-up', 'driver_declined' => 'bi-hand-thumbs-down', 'delivery_failed' => 'bi-exclamation-triangle'][$h->status] ?? 'bi-dot' }}" aria-hidden="true"></i>
                                <div>{{ \App\Support\StoredText::translate($h->description) ?: __(\Illuminate\Support\Str::headline($h->status)) }}</div>
                                <div class="small text-body-secondary">{{ $h->created_at?->translatedFormat('j M, H:i') }}</div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            var open = document.getElementById('cancel-open');
            if (!open) { return; }
            var deadline = Date.now() + open.dataset.seconds * 1000;
            var timer = setInterval(tick, 1000);

            function tick() {
                var left = Math.max(0, Math.round((deadline - Date.now()) / 1000));
                document.getElementById('cancel-clock').textContent = Math.floor(left / 60) + ':' + String(left % 60).padStart(2, '0');
                if (left === 0) {
                    clearInterval(timer);
                    open.remove();
                    document.getElementById('cancel-closed').hidden = false;
                }
            }
        })();

        document.querySelectorAll('[data-copy]').forEach(function (button) {
            button.addEventListener('click', function () {
                // The clipboard API only exists on https and localhost.
                var field = document.createElement('textarea');
                field.value = button.dataset.copy;
                document.body.appendChild(field);
                field.select();
                var copied = document.execCommand('copy');
                field.remove();
                button.focus();
                if (!copied) { return; }
                button.querySelector('i').className = 'bi bi-check-lg';
                button.setAttribute('aria-label', @json(__('Copied')));
                setTimeout(function () {
                    button.querySelector('i').className = 'bi bi-copy';
                    button.setAttribute('aria-label', @json(__('Copy order number')));
                }, 2000);
            });
        });
    </script>
@endpush
