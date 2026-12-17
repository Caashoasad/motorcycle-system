@extends('layouts.dashboard')

@section('title', 'My deliveries')

@php($cur = config('mdms.currency.symbol'))

@section('content')
    <h1 class="page-title mb-1">My deliveries</h1>
    <p class="page-sub mb-4">Jobs in progress and everything you have delivered.</p>

    @if ($active->isNotEmpty())
        <div class="row g-3 mb-4">
            @foreach ($active as $delivery)
                <div class="col-xl-6">@include('driver.partials.job-card')</div>
            @endforeach
        </div>
    @endif

    <div class="d-card">
        <div class="d-card-head pb-2"><h2 class="d-card-title">History</h2></div>
        @if ($history->isEmpty())
            <div class="empty-state"><i class="bi bi-clock-history"></i>No finished deliveries yet.</div>
        @else
            <div class="table-responsive">
                <table class="table d-table">
                    <thead>
                    <tr><th>Order</th><th>Route</th><th>Status</th><th class="num">Distance</th><th class="num">Driver earnings</th><th>Date</th></tr>
                    </thead>
                    <tbody>
                    @foreach ($history as $d)
                        <tr>
                            <td><a href="{{ route('driver.deliveries.show', $d) }}" class="fw-semibold">{{ $d->order->order_number }}</a>
                                <div class="small text-body-secondary">{{ $d->order->merchant?->shop_name ?? $d->order->order_type->label() }}</div></td>
                            <td class="small" style="max-width: 320px">
                                <div class="text-truncate">{{ $d->order->pickup_address ?? $d->order->merchant?->address }}</div>
                                <div class="text-truncate text-body-secondary"><i class="bi bi-arrow-return-right"></i> {{ $d->order->delivery_address }}</div>
                            </td>
                            <td><span class="st-badge {{ $d->delivery_status->badge() }}">{{ $d->delivery_status->label() }}</span></td>
                            <td class="num">{{ $d->distance_km !== null ? number_format((float) $d->distance_km, 1).' km' : '—' }}</td>
                            <td class="num">
                                {{ $cur }}{{ number_format((float) $d->order->driver_earnings, 2) }}
                                <div class="small text-body-secondary">Fee {{ $cur }}{{ number_format((float) $d->order->delivery_fee, 2) }}</div>
                            </td>
                            <td class="small text-nowrap">{{ ($d->delivered_at ?? $d->updated_at)->format('j M Y, H:i') }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="px-3 pb-3">{{ $history->links() }}</div>
        @endif
    </div>
@endsection
