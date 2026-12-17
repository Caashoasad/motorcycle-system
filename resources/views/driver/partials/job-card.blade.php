{{--
    One delivery job with the next action the driver can take.
    Expects: $delivery (with order + order.merchant loaded). Optional: $detailed (bool) hides the "Details" link.
--}}
@php
    $order = $delivery->order;
    $cur = config('mdms.currency.symbol');
    $status = $delivery->delivery_status->value;
    $waitingForShop = $status === 'accepted' && $order->merchant_id && $order->status->value !== 'ready';
    $mapUrl = fn ($address, $lat = null, $lng = null) => 'https://www.google.com/maps/dir/?api=1&destination='
        .urlencode($lat && $lng ? "{$lat},{$lng}" : $address.', '.config('mdms.market.city'));
    $headingToPickup = in_array($status, ['assigned', 'accepted'], true);
@endphp

<div class="d-card job-card {{ $status === 'assigned' ? 'job-new' : '' }}">
    <div class="d-card-body">
        <div class="d-flex align-items-start gap-2 mb-3">
            <div class="min-w-0">
                <div class="fw-semibold" style="color: var(--d-heading)">{{ $order->merchant?->shop_name ?? $order->order_type->label() }}</div>
                <div class="small text-body-secondary">{{ $order->order_number }} · {{ $order->order_type->label() }}</div>
            </div>
            <span class="st-badge {{ $delivery->delivery_status->badge() }} ms-auto flex-shrink-0">{{ $delivery->delivery_status->label() }}</span>
        </div>

        <ol class="job-route">
            <li class="{{ $headingToPickup ? 'current' : 'done' }}">
                <span class="lbl">Pickup</span>
                <span class="addr">{{ $order->pickup_address ?? $order->merchant?->address ?? '—' }}</span>
            </li>
            <li class="{{ $headingToPickup ? '' : 'current' }}">
                <span class="lbl">Drop-off</span>
                <span class="addr">{{ $order->delivery_address }}</span>
            </li>
        </ol>

        <div class="d-flex flex-wrap gap-2 small text-body-secondary mb-3">
            @if ($delivery->distance_km !== null)<span class="chip"><i class="bi bi-signpost-2"></i>{{ number_format((float) $delivery->distance_km, 1) }} km</span>@endif
            <span class="chip"><i class="bi bi-cash-coin"></i>Fee {{ $cur }}{{ number_format((float) $order->delivery_fee, 2) }}</span>
            <span class="chip"><i class="bi bi-wallet2"></i>You earn {{ $cur }}{{ number_format((float) $order->driver_earnings, 2) }}</span>
        </div>

        @if ($waitingForShop)
            <div class="info-strip attention mb-3"><i class="bi bi-hourglass-split"></i>
                Waiting for the shop: <strong>{{ $order->status->label() }}</strong>. Pick up once it's ready.</div>
        @endif

        <div class="d-flex flex-wrap gap-2">
            @switch($status)
                @case('assigned')
                    <form method="POST" action="{{ route('driver.deliveries.transition', [$delivery, 'accept']) }}" class="flex-grow-1">
                        @csrf @method('PATCH')
                        <button class="btn btn-mdms w-100" type="submit"><i class="bi bi-check2-circle me-1"></i> Accept job</button>
                    </form>
                    <button class="btn btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#decline-{{ $delivery->id }}"
                            aria-expanded="false" aria-controls="decline-{{ $delivery->id }}">Decline</button>
                    @break
                @case('accepted')
                    <form method="POST" action="{{ route('driver.deliveries.transition', [$delivery, 'pickup']) }}" class="flex-grow-1">
                        @csrf @method('PATCH')
                        <button class="btn btn-mdms w-100" type="submit" @disabled($waitingForShop)><i class="bi bi-box-arrow-up me-1"></i> Picked up</button>
                    </form>
                    @break
                @case('picked_up')
                    <form method="POST" action="{{ route('driver.deliveries.transition', [$delivery, 'on-the-way']) }}" class="flex-grow-1">
                        @csrf @method('PATCH')
                        <button class="btn btn-mdms w-100" type="submit"><i class="bi bi-scooter me-1"></i> Start trip to customer</button>
                    </form>
                    @break
                @case('on_the_way')
                    <form method="POST" action="{{ route('driver.deliveries.transition', [$delivery, 'deliver']) }}" class="flex-grow-1"
                          data-confirm="Confirm that {{ $order->order_number }} was handed to the customer?" onsubmit="return confirm(this.dataset.confirm)">
                        @csrf @method('PATCH')
                        <button class="btn btn-success w-100" type="submit"><i class="bi bi-check2-all me-1"></i> Mark delivered</button>
                    </form>
                    @break
            @endswitch

            @if (in_array($status, ['accepted', 'picked_up', 'on_the_way'], true))
                @php($phone = $headingToPickup ? $order->pickup_contact_phone : $order->delivery_contact_phone)
                @if ($phone)
                    <a href="tel:{{ $phone }}" class="btn btn-outline-secondary" aria-label="Call {{ $headingToPickup ? 'pickup contact' : 'customer' }}"><i class="bi bi-telephone"></i></a>
                @endif
                <a href="{{ $headingToPickup ? $mapUrl($order->pickup_address ?? $order->merchant?->address, $order->pickup_latitude, $order->pickup_longitude) : $mapUrl($order->delivery_address, $order->delivery_latitude, $order->delivery_longitude) }}"
                   target="_blank" rel="noopener" class="btn btn-outline-secondary" aria-label="Directions"><i class="bi bi-sign-turn-right"></i></a>
            @endif
            @empty($detailed)
                <a href="{{ route('driver.deliveries.show', $delivery) }}" class="btn btn-outline-secondary">Details</a>
            @endempty
            @if (in_array($status, ['accepted', 'picked_up', 'on_the_way'], true))
                <button class="btn btn-outline-danger" type="button" data-bs-toggle="collapse" data-bs-target="#fail-{{ $delivery->id }}"
                        aria-expanded="false" aria-controls="fail-{{ $delivery->id }}" aria-label="Report a problem"><i class="bi bi-exclamation-triangle"></i></button>
            @endif
        </div>

        @if (in_array($status, ['accepted', 'picked_up', 'on_the_way'], true))
            <form method="POST" action="{{ route('driver.deliveries.transition', [$delivery, 'fail']) }}" class="collapse mt-3" id="fail-{{ $delivery->id }}"
                  data-confirm="Mark {{ $order->order_number }} as failed? The order will be cancelled." onsubmit="return confirm(this.dataset.confirm)">
                @csrf @method('PATCH')
                <label for="fail-reason-{{ $delivery->id }}" class="form-label small fw-medium">Can't complete this delivery? Tell us why.</label>
                <div class="input-group">
                    <input id="fail-reason-{{ $delivery->id }}" name="reason" maxlength="300" required class="form-control"
                           placeholder="e.g. Customer not answering, wrong address">
                    <button class="btn btn-danger" type="submit">Report failed</button>
                </div>
            </form>
        @endif

        @if ($status === 'assigned')
            <form method="POST" action="{{ route('driver.deliveries.transition', [$delivery, 'reject']) }}" class="collapse mt-3" id="decline-{{ $delivery->id }}">
                @csrf @method('PATCH')
                <label for="reason-{{ $delivery->id }}" class="form-label small fw-medium">Reason (optional)</label>
                <div class="input-group">
                    <input id="reason-{{ $delivery->id }}" name="reason" maxlength="300" class="form-control" placeholder="e.g. Too far, motorcycle problem">
                    <button class="btn btn-outline-danger" type="submit">Decline job</button>
                </div>
            </form>
        @endif
    </div>
</div>
