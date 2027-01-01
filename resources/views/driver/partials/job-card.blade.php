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
            <span class="list-ico"><i class="bi {{ $order->order_type->icon() }}" aria-hidden="true"></i></span>
            <div class="min-w-0">
                <div class="fw-semibold" style="color: var(--d-heading)">{{ $order->merchant?->shop_name ?? $order->order_type->label() }}</div>
                <div class="small text-body-secondary">{{ $order->order_number }}, {{ $order->order_type->label() }}</div>
            </div>
            <span class="ms-auto flex-shrink-0">@include('partials.status-badge', ['status' => $delivery->delivery_status])</span>
        </div>

        <ol class="job-route">
            <li class="{{ $headingToPickup ? 'current' : 'done' }}">
                <span class="lbl">{{ __('Pickup') }}</span>
                <span class="addr">{{ $order->pickup_address ?? $order->merchant?->address ?? '—' }}</span>
            </li>
            <li class="{{ $headingToPickup ? '' : 'current' }}">
                <span class="lbl">{{ __('Drop-off') }}</span>
                <span class="addr">{{ $order->delivery_address }}</span>
            </li>
        </ol>

        <div class="d-flex flex-wrap gap-2 small text-body-secondary mb-3">
            @if ($delivery->distance_km !== null)<span class="chip"><i class="bi bi-signpost-2"></i>{{ number_format((float) $delivery->distance_km, 1) }} km</span>@endif
            <span class="chip"><i class="bi bi-cash-coin"></i>{{ __('Fee') }} {{ $cur }}{{ number_format((float) $order->delivery_fee, 2) }}</span>
            <span class="chip"><i class="bi bi-wallet2"></i>{{ __('You earn') }} {{ $cur }}{{ number_format((float) $order->driver_earnings, 2) }}</span>
        </div>

        @if ($waitingForShop)
            <div class="info-strip attention mb-3"><i class="bi bi-hourglass-split"></i>
                {{ __('Waiting for the shop:') }} <strong>{{ $order->status->label() }}</strong>{{ __('. Pick up once it\'s ready.') }}</div>
        @endif

        <div class="d-flex flex-wrap gap-2">
            @switch($status)
                @case('assigned')
                    <form method="POST" action="{{ route('driver.deliveries.transition', [$delivery, 'accept']) }}" class="flex-grow-1">
                        @csrf @method('PATCH')
                        <button class="btn btn-mdms w-100" type="submit"><i class="bi bi-check2-circle me-1"></i> {{ __('Accept job') }}</button>
                    </form>
                    <button class="btn btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#decline-{{ $delivery->id }}"
                            aria-expanded="false" aria-controls="decline-{{ $delivery->id }}"><i class="bi bi-x-lg" aria-hidden="true"></i> {{ __('Decline') }}</button>
                    @break
                @case('accepted')
                    <form method="POST" action="{{ route('driver.deliveries.transition', [$delivery, 'pickup']) }}" class="flex-grow-1">
                        @csrf @method('PATCH')
                        <button class="btn btn-mdms w-100" type="submit" @disabled($waitingForShop)><i class="bi bi-box-arrow-up me-1"></i> {{ __('Picked up') }}</button>
                    </form>
                    @break
                @case('picked_up')
                    <form method="POST" action="{{ route('driver.deliveries.transition', [$delivery, 'on-the-way']) }}" class="flex-grow-1">
                        @csrf @method('PATCH')
                        <button class="btn btn-mdms w-100" type="submit"><i class="bi bi-scooter me-1"></i> {{ __('Start trip to customer') }}</button>
                    </form>
                    @break
                @case('on_the_way')
                    <form method="POST" action="{{ route('driver.deliveries.transition', [$delivery, 'deliver']) }}" class="flex-grow-1"
                          data-confirm="{{ __('Confirm that :order was handed to the customer?', ['order' => $order->order_number]) }}" onsubmit="return confirm(this.dataset.confirm)">
                        @csrf @method('PATCH')
                        <button class="btn btn-success w-100" type="submit"><i class="bi bi-check2-all me-1"></i> {{ __('Mark delivered') }}</button>
                    </form>
                    @break
            @endswitch

            @if (in_array($status, ['accepted', 'picked_up', 'on_the_way'], true))
                @php($phone = $headingToPickup ? $order->pickup_contact_phone : $order->delivery_contact_phone)
                @if ($phone)
                    <a href="tel:{{ $phone }}" class="btn btn-outline-secondary"><i class="bi bi-telephone me-1" aria-hidden="true"></i>{{ __('Call') }}</a>
                @endif
                <a href="{{ $headingToPickup ? $mapUrl($order->pickup_address ?? $order->merchant?->address, $order->pickup_latitude, $order->pickup_longitude) : $mapUrl($order->delivery_address, $order->delivery_latitude, $order->delivery_longitude) }}"
                   target="_blank" rel="noopener" class="btn btn-outline-secondary"><i class="bi bi-sign-turn-right me-1" aria-hidden="true"></i>{{ __('Directions') }}</a>
            @endif
            @empty($detailed)
                <a href="{{ route('driver.deliveries.show', $delivery) }}" class="btn btn-outline-secondary"><i class="bi bi-eye" aria-hidden="true"></i> {{ __('Details') }}</a>
            @endempty
            @if (in_array($status, ['accepted', 'picked_up', 'on_the_way'], true))
                <button class="btn btn-outline-danger" type="button" data-bs-toggle="collapse" data-bs-target="#fail-{{ $delivery->id }}"
                        aria-expanded="false" aria-controls="fail-{{ $delivery->id }}" aria-label="{{ __('Report a problem') }}"><i class="bi bi-exclamation-triangle"></i></button>
            @endif
        </div>

        @if (in_array($status, ['accepted', 'picked_up', 'on_the_way'], true))
            <form method="POST" action="{{ route('driver.deliveries.transition', [$delivery, 'fail']) }}" class="collapse mt-3" id="fail-{{ $delivery->id }}"
                  data-confirm="{{ __('Mark :order as failed? The order will be cancelled.', ['order' => $order->order_number]) }}" onsubmit="return confirm(this.dataset.confirm)">
                @csrf @method('PATCH')
                <label for="fail-reason-{{ $delivery->id }}" class="form-label small fw-medium">{{ __('Can\'t complete this delivery? Tell us why.') }}</label>
                <div class="input-group">
                    <input id="fail-reason-{{ $delivery->id }}" name="reason" maxlength="300" required class="form-control"
                           placeholder="{{ __('e.g. Customer not answering, wrong address') }}">
                    <button class="btn btn-danger" type="submit"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i> {{ __('Report failed') }}</button>
                </div>
            </form>
        @endif

        @if ($status === 'assigned')
            <form method="POST" action="{{ route('driver.deliveries.transition', [$delivery, 'reject']) }}" class="collapse mt-3" id="decline-{{ $delivery->id }}">
                @csrf @method('PATCH')
                <label for="reason-{{ $delivery->id }}" class="form-label small fw-medium">{{ __('Reason (optional)') }}</label>
                <div class="input-group">
                    <input id="reason-{{ $delivery->id }}" name="reason" maxlength="300" class="form-control" placeholder="{{ __('e.g. Too far, motorcycle problem') }}">
                    <button class="btn btn-outline-danger" type="submit"><i class="bi bi-x-lg" aria-hidden="true"></i> {{ __('Decline job') }}</button>
                </div>
            </form>
        @endif
    </div>
</div>
