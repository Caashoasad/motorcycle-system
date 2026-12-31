@extends('layouts.customer')

@section('title', __('Order :order', ['order' => $order->order_number]))

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('customer.orders.index') }}">{{ __('My orders') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $order->order_number }}</li>
@endsection

@php
    $cur = config('mdms.currency.symbol');
    $payment = $order->payments->sortByDesc('id')->first();
    $driver = $order->delivery?->driver;
    $mapLink = fn ($lat, $lng) => ($lat && $lng) ? "https://www.openstreetmap.org/?mlat={$lat}&mlon={$lng}#map=17/{$lat}/{$lng}" : null;
@endphp

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <h1 class="page-title"><i class="bi {{ $order->order_type->icon() }} page-ico" aria-hidden="true"></i>{{ $order->merchant?->shop_name ?? $order->order_type->label() }}</h1>
            <p class="page-sub">{{ __('Order :order', ['order' => $order->order_number]) }}, {{ $order->created_at->translatedFormat('j M Y H:i') }}</p>
        </div>
        @include('partials.status-badge', ['status' => $order->status, 'large' => true])
    </div>

    @if ($order->status->value !== 'cancelled')
        <div class="mb-4 pb-2">@include('customer.partials.journey')</div>
    @else
        <div class="alert alert-danger"><i class="bi bi-x-circle me-1" aria-hidden="true"></i> {{ __('This order was cancelled.') }} {{ \App\Support\StoredText::translate($order->cancellation_reason) }}</div>
    @endif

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

            {{-- Route --}}
            <div class="d-card mb-4">
                <div class="d-card-body">
                    <div class="row g-4">
                        @foreach ([
                            ['bi-box-arrow-up', __('Pickup'), $order->pickup_address, $order->pickup_contact_name, $order->pickup_contact_phone, $mapLink($order->pickup_latitude, $order->pickup_longitude)],
                            ['bi-geo-alt', __('Deliver to'), $order->delivery_address, $order->delivery_contact_name, $order->delivery_contact_phone, $mapLink($order->delivery_latitude, $order->delivery_longitude)],
                        ] as [$icon, $label, $address, $name, $phone, $map])
                            <div class="col-md-6">
                                <h2 class="d-card-title mb-2"><i class="bi {{ $icon }}" aria-hidden="true"></i>{{ $label }}</h2>
                                <div class="mb-1">{{ $address }}</div>
                                @if ($name || $phone)
                                    <div class="small text-body-secondary"><i class="bi bi-person me-1" aria-hidden="true"></i>{{ $name }} @if ($phone)<a href="tel:{{ $phone }}" class="text-nowrap">{{ $phone }}</a>@endif</div>
                                @endif
                                @if ($map)
                                    <a href="{{ $map }}" target="_blank" rel="noopener" class="small"><i class="bi bi-map me-1" aria-hidden="true"></i>{{ __('View on map') }}</a>
                                @endif
                            </div>
                        @endforeach
                    </div>
                    @if ($order->notes)
                        <p class="border-top pt-3 mt-3 mb-0"><i class="bi bi-chat-left-text me-1 text-mdms-orange" aria-hidden="true"></i><span class="text-body-secondary">{{ __('Your note:') }}</span> {{ $order->notes }}</p>
                    @endif
                </div>
            </div>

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

        <div class="col-lg-5">
            @error('cancel') <div class="alert alert-danger">{{ $message }}</div> @enderror
            @error('review') <div class="alert alert-danger">{{ $message }}</div> @enderror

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

            {{-- What was ordered and what it cost --}}
            <div class="d-card mb-4">
                @if ($order->items->isNotEmpty())
                    <div class="d-card-head pb-2"><h2 class="d-card-title"><i class="bi bi-receipt" aria-hidden="true"></i>{{ __('Your order') }}</h2></div>
                    @foreach ($order->items as $item)
                        <div class="list-row">
                            <span class="fw-semibold">{{ $item->quantity }}×</span>
                            <span class="flex-grow-1 min-w-0">{{ $item->product_name }}</span>
                            <span class="price small">{{ $cur }}{{ number_format((float) $item->subtotal, 2) }}</span>
                        </div>
                    @endforeach
                @endif
                <div class="d-card-body {{ $order->items->isNotEmpty() ? 'border-top' : '' }}">
                    <dl class="totals">
                        @if ($order->subtotal > 0)
                            <div><dt><i class="bi bi-bag" aria-hidden="true"></i>{{ __('Subtotal') }}</dt><dd>{{ $cur }}{{ number_format((float) $order->subtotal, 2) }}</dd></div>
                        @endif
                        <div>
                            <dt><i class="bi bi-scooter" aria-hidden="true"></i>{{ __('Delivery fee') }} @if ($order->delivery?->distance_km)({{ $order->delivery->distance_km }} km)@endif</dt>
                            <dd>{{ $cur }}{{ number_format((float) $order->delivery_fee, 2) }}</dd>
                        </div>
                        <div class="grand"><dt><i class="bi bi-cash-stack" aria-hidden="true"></i>{{ __('Total') }}</dt><dd>{{ $cur }}{{ number_format((float) $order->total_amount, 2) }}</dd></div>
                    </dl>
                    @if ($payment)
                        <div class="d-flex justify-content-between align-items-center mt-3">
                            <span><i class="bi {{ $payment->payment_method->icon() }} me-2 text-mdms-orange" aria-hidden="true"></i>{{ $payment->payment_method->label() }}</span>
                            @include('partials.status-badge', ['status' => $payment->payment_status])
                        </div>
                    @endif
                </div>
            </div>

            {{-- Actions --}}
            <div class="d-grid gap-2">
                <a href="{{ route('support.index', ['order' => $order->order_number]) }}" class="btn btn-outline-secondary"><i class="bi bi-headset me-1" aria-hidden="true"></i> {{ __('Get help with this order') }}</a>
                @if ($order->status->value === 'pending')
                    <button class="btn btn-link text-danger" type="button" data-bs-toggle="collapse" data-bs-target="#cancelBox" aria-expanded="false" aria-controls="cancelBox"><i class="bi bi-x-circle me-1" aria-hidden="true"></i> {{ __('Cancel order') }}</button>
                    <div class="collapse" id="cancelBox">
                        <form method="POST" action="{{ route('customer.orders.cancel', $order) }}" class="d-card p-3">
                            @csrf @method('PATCH')
                            <label for="cancel-reason" class="form-label"><i class="bi bi-chat-left-text" aria-hidden="true"></i>{{ __('Why are you cancelling? (optional)') }}</label>
                            <input id="cancel-reason" name="reason" maxlength="500" class="form-control mb-2" placeholder="{{ __('Ordered by mistake') }}">
                            <button class="btn btn-danger w-100" type="submit"><i class="bi bi-x-circle me-1" aria-hidden="true"></i> {{ __('Yes, cancel this order') }}</button>
                        </form>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
