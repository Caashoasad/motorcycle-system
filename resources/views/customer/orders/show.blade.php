@extends('layouts.customer')

@section('title', 'Order '.$order->order_number)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('customer.orders.index') }}">My orders</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $order->order_number }}</li>
@endsection

@php
    $cur = config('mdms.currency.symbol');
    $payment = $order->payments->sortByDesc('id')->first();
    $steps = $order->merchant_id
        ? ['pending' => 'Placed', 'confirmed' => 'Confirmed', 'preparing' => 'Preparing', 'on_the_way' => 'On the way', 'delivered' => 'Delivered']
        : ['pending' => 'Requested', 'assigned' => 'Driver assigned', 'picked_up' => 'Picked up', 'on_the_way' => 'On the way', 'delivered' => 'Delivered'];
    $flow = ['pending', 'confirmed', 'preparing', 'ready', 'assigned', 'picked_up', 'on_the_way', 'delivered'];
    $reached = array_search($order->status->value, $flow, true);
    $mapLink = fn ($lat, $lng) => ($lat && $lng) ? "https://www.openstreetmap.org/?mlat={$lat}&mlon={$lng}#map=17/{$lat}/{$lng}" : null;
@endphp

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <div class="page-eyebrow">{{ $order->order_type->label() }}</div>
            <h1 class="page-title">{{ $order->order_number }}</h1>
            <p class="page-sub">Placed {{ $order->created_at->format('j M Y \a\t H:i') }}</p>
        </div>
        <span class="st-badge {{ $order->status->badge() }} fs-6 px-3 py-2">{{ $order->status->label() }}</span>
    </div>

    {{-- Progress --}}
    @if ($order->status->value !== 'cancelled')
        <div class="d-card mb-3">
            <div class="d-card-body">
                <div class="d-flex justify-content-between gap-2 flex-wrap">
                    @foreach ($steps as $key => $label)
                        @php($done = $reached !== false && array_search($key, $flow, true) <= $reached)
                        <div class="text-center flex-fill" style="min-width: 90px">
                            <div class="mx-auto mb-1 rounded-circle d-grid" style="width:34px;height:34px;place-items:center;
                                background: {{ $done ? 'var(--d-accent)' : 'var(--d-track)' }}; color: {{ $done ? '#14213D' : 'var(--d-faint)' }}">
                                <i class="bi {{ $done ? 'bi-check-lg' : 'bi-circle' }}"></i>
                            </div>
                            <div class="small {{ $done ? 'fw-semibold' : 'text-body-secondary' }}">{{ $label }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @else
        <div class="alert alert-danger">This order was cancelled{{ $order->cancellation_reason ? ': '.$order->cancellation_reason : '.' }}</div>
    @endif

    <div class="row g-3">
        <div class="col-lg-7">
            {{-- Live map: from the moment a driver accepts the job --}}
            @if ($order->delivery?->driver_id && in_array($order->delivery->delivery_status->value, ['accepted', 'picked_up', 'on_the_way', 'delivered'], true))
                <div class="d-card mb-3 overflow-hidden">
                    <div class="d-card-head pb-2">
                        <div><h2 class="d-card-title">{{ $order->status->isFinal() ? 'Delivery route' : 'Track your driver' }}</h2></div>
                    </div>
                    <div class="track-map" data-track-url="{{ route('customer.orders.tracking', $order) }}" data-status-target="#trackStatus"
                         role="img" aria-label="Map showing the driver, the pickup point and your address"></div>
                    <div class="px-3 py-2 small text-body-secondary" id="trackStatus" aria-live="polite">Loading map…</div>
                </div>
                @include('partials.map-assets')
            @endif

            {{-- Route --}}
            <div class="d-card mb-3">
                <div class="d-card-body">
                    <h2 class="d-card-title mb-3">Pickup &amp; delivery</h2>
                    <div class="row g-3">
                        @foreach ([
                            ['Pickup', 'bi-box-arrow-up', $order->pickup_address, $order->pickup_contact_name, $order->pickup_contact_phone, $mapLink($order->pickup_latitude, $order->pickup_longitude)],
                            ['Deliver to', 'bi-geo-alt-fill', $order->delivery_address, $order->delivery_contact_name, $order->delivery_contact_phone, $mapLink($order->delivery_latitude, $order->delivery_longitude)],
                        ] as [$label, $icon, $address, $name, $phone, $map])
                            <div class="col-md-6">
                                <div class="small text-body-secondary fw-semibold text-uppercase mb-1" style="letter-spacing:.05em">
                                    <i class="bi {{ $icon }} text-mdms-orange me-1"></i>{{ $label }}
                                </div>
                                <div class="mb-1">{{ $address }}</div>
                                @if ($name || $phone)
                                    <div class="small"><i class="bi bi-person me-1"></i>{{ $name }}
                                        @if ($phone) · <a href="tel:{{ $phone }}">{{ $phone }}</a>@endif
                                    </div>
                                @endif
                                @if ($map)
                                    <a href="{{ $map }}" target="_blank" rel="noopener" class="small"><i class="bi bi-map me-1"></i>View on map</a>
                                @endif
                            </div>
                        @endforeach
                    </div>
                    @if ($order->notes)
                        <div class="info-strip mt-3"><i class="bi bi-chat-left-text"></i><span>{{ $order->notes }}</span></div>
                    @endif
                </div>
            </div>

            {{-- Items --}}
            @if ($order->items->isNotEmpty())
                <div class="d-card mb-3">
                    <div class="d-card-head pb-2"><h2 class="d-card-title">Items from {{ $order->merchant?->shop_name }}</h2></div>
                    @foreach ($order->items as $item)
                        <div class="list-row">
                            <span class="st-badge secondary">{{ $item->quantity }}×</span>
                            <span class="flex-grow-1">{{ $item->product_name }}</span>
                            <span class="small text-body-secondary">{{ $cur }}{{ number_format((float) $item->unit_price, 2) }}</span>
                            <span class="price small">{{ $cur }}{{ number_format((float) $item->subtotal, 2) }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="col-lg-5">
            <div class="d-card mb-3">
                <div class="d-card-body">
                    <h2 class="d-card-title mb-3">Payment</h2>
                    @if ($order->subtotal > 0)
                        <div class="d-flex justify-content-between mb-1"><span class="text-body-secondary">Items</span><span>{{ $cur }}{{ number_format((float) $order->subtotal, 2) }}</span></div>
                    @endif
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-body-secondary">Delivery fee
                            @if ($order->delivery?->distance_km) <span class="small">({{ $order->delivery->distance_km }} km)</span>@endif
                        </span>
                        <span>{{ $cur }}{{ number_format((float) $order->delivery_fee, 2) }}</span>
                    </div>
                    <div class="d-flex justify-content-between fs-5 fw-bold border-top pt-2 mt-2">
                        <span>Total</span><span class="price">{{ $cur }}{{ number_format((float) $order->total_amount, 2) }}</span>
                    </div>
                    @if ($payment)
                        <div class="d-flex justify-content-between align-items-center mt-3">
                            <span>{{ $payment->payment_method->label() }}</span>
                            <span class="st-badge {{ $payment->payment_status->badge() }}">{{ $payment->payment_status->label() }}</span>
                        </div>
                    @endif
                </div>
            </div>

            @error('cancel') <div class="alert alert-danger">{{ $message }}</div> @enderror
            @error('review') <div class="alert alert-danger">{{ $message }}</div> @enderror

            {{-- Driver --}}
            @if ($order->delivery?->driver)
                <div class="d-card mb-3">
                    <div class="d-card-body d-flex align-items-center gap-3">
                        <span class="sb-avatar">{{ mb_strtoupper(mb_substr($order->delivery->driver->full_name, 0, 1)) }}</span>
                        <div class="flex-grow-1">
                            <div class="small text-body-secondary">Your driver</div>
                            <div class="fw-semibold">{{ $order->delivery->driver->full_name }}</div>
                        </div>
                        <a href="tel:{{ $order->delivery->driver->phone }}" class="btn btn-sm btn-navy"><i class="bi bi-telephone"></i> Call</a>
                    </div>
                </div>
            @endif

            {{-- Rate --}}
            @if ($order->status->value === 'delivered')
                <div class="d-card mb-3">
                    <div class="d-card-body">
                        <h2 class="d-card-title mb-3"><i class="bi bi-star text-mdms-orange me-1"></i> Your rating</h2>
                        @if ($order->review)
                            @foreach (['driver_rating' => 'Driver', 'merchant_rating' => 'Shop'] as $field => $label)
                                @if ($order->review->$field)
                                    <div class="d-flex justify-content-between mb-1">
                                        <span>{{ $label }}</span>
                                        <span class="text-mdms-orange" aria-label="{{ $order->review->$field }} out of 5">
                                            @for ($i = 1; $i <= 5; $i++)<i class="bi {{ $i <= $order->review->$field ? 'bi-star-fill' : 'bi-star' }}"></i>@endfor
                                        </span>
                                    </div>
                                @endif
                            @endforeach
                            @if ($order->review->comment)<p class="small text-body-secondary mt-2 mb-0">“{{ $order->review->comment }}”</p>@endif
                        @else
                            <form method="POST" action="{{ route('customer.orders.review', $order) }}">
                                @csrf
                                @foreach (array_filter(['driver_rating' => $order->delivery?->driver_id ? 'Driver' : null, 'merchant_rating' => $order->merchant_id ? 'Shop' : null]) as $field => $label)
                                    <fieldset class="mb-3">
                                        <legend class="form-label fw-medium fs-6 mb-1">{{ $label }}</legend>
                                        <div class="star-input">
                                            @for ($i = 5; $i >= 1; $i--)
                                                <input type="radio" id="{{ $field }}-{{ $i }}" name="{{ $field }}" value="{{ $i }}" @checked((int) old($field) === $i)>
                                                <label for="{{ $field }}-{{ $i }}" title="{{ $i }} star{{ $i > 1 ? 's' : '' }}"><i class="bi bi-star-fill"></i><span class="visually-hidden">{{ $i }} stars</span></label>
                                            @endfor
                                        </div>
                                        @error($field) <div class="text-danger small">{{ $message }}</div> @enderror
                                    </fieldset>
                                @endforeach
                                <textarea name="comment" rows="2" maxlength="1000" class="form-control mb-3" placeholder="Anything to add? (optional)" aria-label="Comment">{{ old('comment') }}</textarea>
                                <button class="btn btn-mdms w-100" type="submit">Submit rating</button>
                            </form>
                        @endif
                    </div>
                </div>
            @endif

            {{-- Actions --}}
            <div class="d-card mb-3">
                <div class="d-card-body d-grid gap-2">
                    @if ($order->status->value === 'pending')
                        <button class="btn btn-outline-danger" type="button" data-bs-toggle="collapse" data-bs-target="#cancelBox" aria-expanded="false" aria-controls="cancelBox">
                            <i class="bi bi-x-circle me-1"></i> Cancel order
                        </button>
                        <div class="collapse" id="cancelBox">
                            <form method="POST" action="{{ route('customer.orders.cancel', $order) }}" class="pt-2">
                                @csrf @method('PATCH')
                                <label for="cancel-reason" class="form-label small">Why are you cancelling? (optional)</label>
                                <input id="cancel-reason" name="reason" maxlength="500" class="form-control form-control-sm mb-2" placeholder="e.g. Ordered by mistake">
                                <button class="btn btn-danger btn-sm w-100" type="submit">Yes, cancel this order</button>
                            </form>
                        </div>
                    @endif
                    <a href="{{ route('support.index', ['order' => $order->order_number]) }}" class="btn btn-outline-secondary">
                        <i class="bi bi-life-preserver me-1"></i> Get help with this order
                    </a>
                </div>
            </div>

            <div class="d-card">
                <div class="d-card-body">
                    <h2 class="d-card-title mb-3">History</h2>
                    <ul class="timeline">
                        @foreach ($order->statusHistory->sortByDesc('created_at') as $h)
                            <li>
                                <div class="fw-semibold small">{{ \Illuminate\Support\Str::headline($h->status) }}</div>
                                <div class="small text-body-secondary">{{ $h->description }}</div>
                                <div class="small text-body-tertiary">{{ $h->created_at?->format('j M, H:i') }}</div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    </div>
@endsection
