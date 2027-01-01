@extends('layouts.dashboard')

@section('title', $order->order_number)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.orders.index') }}">{{ __('Orders') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $order->order_number }}</li>
@endsection

@php
    $cur = config('mdms.currency.symbol');
    $delivery = $order->delivery;
    $canAssign = \App\Services\Delivery\DeliveryWorkflow::canAssign($order);
    $fmt = fn ($d) => $d?->translatedFormat('j M Y, H:i') ?? '—';
@endphp

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <div class="page-eyebrow mb-2"><i class="bi {{ $order->order_type->icon() }} text-mdms-orange me-1" aria-hidden="true"></i>{{ $order->order_type->label() }}</div>
            <h1 class="page-title"><i class="bi bi-receipt page-ico" aria-hidden="true"></i>{{ $order->order_number }}</h1>
            <p class="page-sub">{{ __('Placed :date', ['date' => $fmt($order->created_at)]) }}, {{ $order->merchant?->shop_name ?? __('No merchant') }}</p>
        </div>
        @include('partials.status-badge', ['status' => $order->status, 'large' => true])
    </div>

    @if ($order->status->value === 'cancelled')
        <div class="alert alert-danger">
            <i class="bi bi-x-circle me-1" aria-hidden="true"></i>{{ __('Cancelled') }}: {{ $fmt($order->cancelled_at) }}{{ $order->cancellation_reason ? '. '.\App\Support\StoredText::translate($order->cancellation_reason) : '' }}
        </div>
    @endif

    <div class="row g-4">
        <div class="col-xl-8">
            @if ($delivery?->driver_id || $delivery?->route()->exists())
                <div class="d-card mb-4 overflow-hidden">
                    <div class="d-card-head pb-2"><div><h2 class="d-card-title"><i class="bi bi-map" aria-hidden="true"></i>{{ __('Route') }}</h2><p class="d-card-sub">{{ __('Pickup (orange), drop-off (navy), driver and the trail driven.') }}</p></div></div>
                    <div class="track-map" data-track-url="{{ route('admin.orders.tracking', $order) }}" data-status-target="#trackStatus"
                         role="img" aria-label="{{ __('Map of this order\'s route') }}"></div>
                    <div class="px-3 py-2 small text-body-secondary" id="trackStatus" aria-live="polite">{{ __('Loading map…') }}</div>
                </div>
                @include('partials.map-assets')
            @endif

            <div class="d-card mb-4">
                <div class="d-card-body">
                    <div class="row g-4">
                        @foreach ([
                            [__('Pickup'), $order->pickup_address ?? $order->merchant?->address, $order->pickup_contact_name, $order->pickup_contact_phone],
                            [__('Drop-off'), $order->delivery_address, $order->delivery_contact_name, $order->delivery_contact_phone],
                        ] as [$label, $address, $name, $phone])
                            <div class="col-md-6">
                                <div class="page-eyebrow mb-1"><i class="bi {{ $loop->first ? 'bi-box-arrow-up' : 'bi-geo-alt' }} text-mdms-orange me-1" aria-hidden="true"></i>{{ $label }}</div>
                                <div class="fw-semibold">{{ $address ?? '—' }}</div>
                                <div class="small text-body-secondary">{{ $name ?? '—' }}, {{ $phone ?? __('no phone') }}</div>
                            </div>
                        @endforeach
                    </div>
                    @if ($order->notes)
                        <div class="info-strip mt-3"><i class="bi bi-chat-left-text"></i>{{ $order->notes }}</div>
                    @endif
                </div>
            </div>

            <div class="d-card mb-4">
                <div class="d-card-head pb-2"><h2 class="d-card-title"><i class="bi bi-bag" aria-hidden="true"></i>{{ __('Items & totals') }}</h2></div>
                <div class="table-responsive">
                    <table class="table d-table">
                        <thead><tr><th>{{ __('Item') }}</th><th class="num">{{ __('Qty') }}</th><th class="num">{{ __('Unit') }}</th><th class="num">{{ __('Subtotal') }}</th></tr></thead>
                        <tbody>
                        @forelse ($order->items as $item)
                            <tr>
                                <td>{{ $item->product_name }}@if ($item->optionsLabel())<div class="small text-body-secondary">{{ $item->optionsLabel() }}</div>@endif</td>
                                <td class="num">{{ $item->quantity }}</td>
                                <td class="num">{{ $cur }}{{ number_format((float) $item->unit_price, 2) }}</td>
                                <td class="num">{{ $cur }}{{ number_format((float) $item->subtotal, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-body-secondary">{{ __('No items in this kind of order.') }}</td></tr>
                        @endforelse
                        <tr><td colspan="3" class="text-end text-body-secondary">{{ __('Items') }}</td><td class="num">{{ $cur }}{{ number_format((float) $order->subtotal, 2) }}</td></tr>
                        <tr><td colspan="3" class="text-end text-body-secondary">{{ __('Delivery fee') }}{{ $delivery?->distance_km !== null ? ' ('.number_format((float) $delivery->distance_km, 1).' km)' : '' }}</td><td class="num">{{ $cur }}{{ number_format((float) $order->delivery_fee, 2) }}</td></tr>
                        <tr><td colspan="3" class="text-end fw-semibold">{{ __('Total') }}</td><td class="num fw-bold">{{ $cur }}{{ number_format((float) $order->total_amount, 2) }}</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="d-card">
                <div class="d-card-body">
                    <h2 class="d-card-title mb-3"><i class="bi bi-clock-history" aria-hidden="true"></i>{{ __('Status history') }}</h2>
                    <ul class="timeline timeline-ico">
                        @foreach ($order->statusHistory->sortByDesc('id') as $h)
                            <li>
                                <i class="bi {{ \App\Enums\OrderStatus::tryFrom($h->status)?->icon() ?? ['driver_assigned' => 'bi-person-check', 'driver_accepted' => 'bi-hand-thumbs-up', 'driver_declined' => 'bi-hand-thumbs-down', 'delivery_failed' => 'bi-exclamation-triangle'][$h->status] ?? 'bi-dot' }}" aria-hidden="true"></i>
                                <div class="fw-semibold small">{{ __(\Illuminate\Support\Str::headline($h->status)) }}</div>
                                <div class="small text-body-secondary">{{ \App\Support\StoredText::translate($h->description) }}</div>
                                <div class="small text-body-tertiary">{{ $fmt($h->created_at) }}{{ $h->changedBy ? ', '.$h->changedBy->full_name.' ('.$h->changedBy->role->label().')' : '' }}</div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            {{-- Delivery --}}
            <div class="d-card mb-3">
                <div class="d-card-body">
                    <h2 class="d-card-title mb-3"><i class="bi bi-scooter" aria-hidden="true"></i>{{ __('Delivery') }}</h2>
                    @if ($delivery)
                        <dl class="row small mb-0">
                            <dt class="col-5 fw-normal text-body-secondary"><i class="bi bi-activity" aria-hidden="true"></i>{{ __('Status') }}</dt>
                            <dd class="col-7">@include('partials.status-badge', ['status' => $delivery->delivery_status])</dd>
                            <dt class="col-5 fw-normal text-body-secondary"><i class="bi bi-scooter" aria-hidden="true"></i>{{ __('Driver') }}</dt>
                            <dd class="col-7">{{ $delivery->driver?->full_name ?? '—' }}@if ($delivery->driver?->phone)<br><a href="tel:{{ $delivery->driver->phone }}">{{ $delivery->driver->phone }}</a>@endif</dd>
                            <dt class="col-5 fw-normal text-body-secondary"><i class="bi bi-person-check" aria-hidden="true"></i>{{ __('Assigned') }}</dt><dd class="col-7">{{ $fmt($delivery->assigned_at) }}</dd>
                            <dt class="col-5 fw-normal text-body-secondary"><i class="bi bi-hand-thumbs-up" aria-hidden="true"></i>{{ __('Accepted') }}</dt><dd class="col-7">{{ $fmt($delivery->accepted_at) }}</dd>
                            <dt class="col-5 fw-normal text-body-secondary"><i class="bi bi-box-arrow-up" aria-hidden="true"></i>{{ __('Picked up') }}</dt><dd class="col-7">{{ $fmt($delivery->picked_up_at) }}</dd>
                            <dt class="col-5 fw-normal text-body-secondary"><i class="bi bi-check2-all" aria-hidden="true"></i>{{ __('Delivered') }}</dt><dd class="col-7 {{ $delivery->failure_reason ? '' : 'mb-0' }}">{{ $fmt($delivery->delivered_at) }}</dd>
                            @if ($delivery->failure_reason)
                                <dt class="col-5 fw-normal text-body-secondary"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i>{{ __('Failure') }}</dt><dd class="col-7 mb-0 text-danger">{{ $delivery->failure_reason }}</dd>
                            @endif
                        </dl>

                        @if ($canAssign)
                            <form method="POST" action="{{ route('admin.dispatch.assign', $order) }}" class="mt-3 pt-3 border-top">
                                @csrf
                                <label for="driver_id" class="form-label small fw-medium">{{ $delivery->driver_id ? __('Reassign to') : __('Assign a driver') }}</label>
                                <div class="input-group input-group-sm">
                                    <select id="driver_id" name="driver_id" class="form-select" required @disabled($drivers->isEmpty())>
                                        <option value="">{{ $drivers->isEmpty() ? __('No free drivers') : __('Choose driver…') }}</option>
                                        @foreach ($drivers as $p)<option value="{{ $p->user_id }}">{{ $p->user->full_name }}</option>@endforeach
                                    </select>
                                    <button class="btn btn-mdms" type="submit" @disabled($drivers->isEmpty())>{{ __('Assign') }}</button>
                                </div>
                            </form>
                        @endif
                    @else
                        <p class="small text-body-secondary mb-0">{{ __('No delivery record.') }}</p>
                    @endif
                </div>
            </div>

            {{-- Assignment history --}}
            @if ($delivery && $delivery->assignments->isNotEmpty())
                <div class="d-card mb-3">
                    <div class="d-card-head pb-2"><h2 class="d-card-title"><i class="bi bi-person-check" aria-hidden="true"></i>{{ __('Driver assignments') }}</h2></div>
                    @foreach ($delivery->assignments as $a)
                        <div class="list-row small">
                            @include('partials.status-badge', ['status' => $a->assignment_status])
                            <div class="flex-grow-1 min-w-0">
                                <div class="fw-semibold text-truncate">{{ $a->driver?->full_name }}</div>
                                <div class="text-body-secondary">{{ $fmt($a->assigned_at) }}{{ $a->assignedBy ? ', '.$a->assignedBy->full_name : '' }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            {{-- People --}}
            <div class="d-card mb-3">
                <div class="d-card-body small">
                    <h2 class="d-card-title mb-3"><i class="bi bi-person" aria-hidden="true"></i>{{ __('Customer') }}</h2>
                    <div class="fw-semibold">{{ $order->customer?->full_name }}</div>
                    <div class="text-body-secondary">{{ $order->customer?->email }}{{ $order->customer?->phone ? ', '.$order->customer->phone : '' }}</div>
                    @if ($order->merchant)
                        <h2 class="d-card-title mt-3 mb-2"><i class="bi bi-shop" aria-hidden="true"></i>{{ __('Merchant') }}</h2>
                        <div class="fw-semibold">{{ $order->merchant->shop_name }}</div>
                        <div class="text-body-secondary">{{ $order->merchant->owner?->full_name }}, {{ $order->merchant->owner?->phone ?? __('no phone') }}</div>
                    @endif
                </div>
            </div>

            {{-- Payment & review --}}
            <div class="d-card">
                <div class="d-card-body small">
                    <h2 class="d-card-title mb-3"><i class="bi bi-credit-card" aria-hidden="true"></i>{{ __('Payment') }}</h2>
                    @forelse ($order->payments as $pay)
                        <div class="d-flex justify-content-between">
                            <span><i class="bi {{ $pay->payment_method->icon() }} me-1" aria-hidden="true"></i>{{ $pay->payment_method->label() }}</span>
                            <span>@include('partials.status-badge', ['status' => $pay->payment_status])
                                {{ $cur }}{{ number_format((float) $pay->amount, 2) }}</span>
                        </div>
                    @empty
                        <span class="text-body-secondary">{{ __('No payment record.') }}</span>
                    @endforelse

                    @if ($order->review)
                        <h2 class="d-card-title mt-3 mb-2"><i class="bi bi-star" aria-hidden="true"></i>{{ __('Review') }}</h2>
                        @if ($order->review->driver_rating)<div>{{ __('Driver') }}: {{ str_repeat('★', $order->review->driver_rating) }}{{ str_repeat('☆', 5 - $order->review->driver_rating) }}</div>@endif
                        @if ($order->review->merchant_rating)<div>{{ __('Shop') }}: {{ str_repeat('★', $order->review->merchant_rating) }}{{ str_repeat('☆', 5 - $order->review->merchant_rating) }}</div>@endif
                        @if ($order->review->comment)<div class="text-body-secondary mt-1">“{{ $order->review->comment }}”</div>@endif
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
