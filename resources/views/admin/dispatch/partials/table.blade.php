{{-- Expects: $orders, $mode (assign|reassign|view), $empty, $drivers (from the parent view). --}}
@php($cur = config('mdms.currency.symbol'))

@if ($orders->isEmpty())
    <div class="empty-state"><i class="bi bi-check2-circle"></i>{{ $empty }}</div>
@else
    {{-- position-relative keeps the visually-hidden labels inside the scroll area on phones. --}}
    <div class="table-responsive position-relative">
        <table class="table d-table">
            <thead>
            <tr>
                <th>Order</th>
                <th>Route</th>
                <th>Status</th>
                <th>{{ $mode === 'assign' ? 'Waiting' : 'Driver' }}</th>
                <th class="num">Fee</th>
                @if ($mode !== 'view')<th style="min-width: 290px">{{ $mode === 'assign' ? 'Assign driver' : 'Reassign' }}</th>@endif
            </tr>
            </thead>
            <tbody>
            @foreach ($orders as $order)
                <tr>
                    <td>
                        <a href="{{ route('admin.orders.show', $order) }}" class="fw-semibold">{{ $order->order_number }}</a>
                        <div class="small text-body-secondary">{{ $order->merchant?->shop_name ?? $order->order_type->label() }} · {{ $order->customer?->full_name }}</div>
                    </td>
                    <td class="small" style="max-width: 300px">
                        <div class="text-truncate"><i class="bi bi-circle text-mdms-orange me-1"></i>{{ $order->pickup_address ?? '—' }}</div>
                        @if ($order->pickup_district)
                            <div class="small text-body-secondary">{{ $order->pickup_district->label() }} pickup</div>
                        @endif
                        <div class="text-truncate text-body-secondary"><i class="bi bi-geo-alt-fill me-1"></i>{{ $order->delivery_address }}</div>
                        @if ($order->delivery_district)
                            <div class="small fw-semibold text-mdms-orange">{{ $order->delivery_district->label() }} area</div>
                        @endif
                    </td>
                    <td>
                        <span class="st-badge {{ $order->status->badge() }}">{{ $order->status->label() }}</span>
                        @if ($order->delivery && $mode !== 'assign')
                            <div class="small text-body-secondary mt-1">{{ $order->delivery->delivery_status->label() }}</div>
                        @endif
                    </td>
                    <td class="small">
                        @if ($mode === 'assign')
                            {{ $order->created_at->diffForHumans(null, true) }}
                        @elseif ($order->delivery?->driver)
                            <div class="fw-semibold">{{ $order->delivery->driver->full_name }}</div>
                            <div class="text-body-secondary">{{ $order->delivery->driver->phone }}</div>
                        @else
                            <span class="text-body-secondary">—</span>
                        @endif
                    </td>
                    <td class="num">{{ $cur }}{{ number_format((float) $order->delivery_fee, 2) }}</td>
                    @if ($mode !== 'view')
                        <td>
                            <form method="POST" action="{{ route('admin.dispatch.assign', $order) }}" class="d-flex gap-2">
                                @csrf
                                <label for="drv-{{ $order->id }}" class="visually-hidden">Driver for {{ $order->order_number }}</label>
                                <select id="drv-{{ $order->id }}" name="driver_id" class="form-select form-select-sm" required @disabled($drivers->isEmpty())>
                                    <option value="">{{ $drivers->isEmpty() ? 'No free drivers' : 'Choose driver…' }}</option>
                                    @foreach ($drivers as $p)
                                        <option value="{{ $p->user_id }}">{{ $p->user->full_name }} · {{ $p->motorcycle_plate }} · {{ $p->district?->label() ?? 'Area not set' }}</option>
                                    @endforeach
                                </select>
                                <button class="btn btn-sm btn-mdms text-nowrap" type="submit" @disabled($drivers->isEmpty())>{{ $mode === 'assign' ? 'Assign' : 'Reassign' }}</button>
                            </form>
                        </td>
                    @endif
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endif
