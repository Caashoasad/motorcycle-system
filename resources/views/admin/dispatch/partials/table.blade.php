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
                <th>{{ __('Order') }}</th>
                <th>{{ __('Route') }}</th>
                <th>{{ __('Status') }}</th>
                <th>{{ $mode === 'assign' ? __('Waiting') : __('Driver') }}</th>
                <th class="num">{{ __('Fee') }}</th>
                @if ($mode !== 'view')<th style="min-width: 290px">{{ $mode === 'assign' ? __('Assign driver') : __('Reassign') }}</th>@endif
            </tr>
            </thead>
            <tbody>
            @foreach ($orders as $order)
                <tr>
                    <td>
                        <a href="{{ route('admin.orders.show', $order) }}" class="fw-semibold">{{ $order->order_number }}</a>
                        <div class="small text-body-secondary">{{ $order->merchant?->shop_name ?? $order->order_type->label() }}, {{ $order->customer?->full_name }}</div>
                    </td>
                    <td class="small" style="max-width: 300px">
                        <div class="text-truncate"><i class="bi bi-circle text-mdms-orange me-1"></i>{{ $order->pickup_address ?? '—' }}</div>
                        @if ($order->pickup_district)
                            <div class="small text-body-secondary">{{ __('Area') }}: {{ $order->pickup_district->label() }}</div>
                        @endif
                        <div class="text-truncate text-body-secondary"><i class="bi bi-geo-alt-fill me-1"></i>{{ $order->delivery_address }}</div>
                        @if ($order->delivery_district)
                            <div class="small fw-semibold" style="color: var(--d-icon-fg)">{{ __('Area') }}: {{ $order->delivery_district->label() }}</div>
                        @endif
                    </td>
                    <td>
                        @include('partials.status-badge', ['status' => $order->status])
                        @if ($order->delivery && $mode !== 'assign')
                            <div class="small text-body-secondary mt-1"><i class="bi {{ $order->delivery->delivery_status->icon() }} me-1" aria-hidden="true"></i>{{ $order->delivery->delivery_status->label() }}</div>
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
                                <label for="drv-{{ $order->id }}" class="visually-hidden">{{ __('Driver') }}, {{ $order->order_number }}</label>
                                <select id="drv-{{ $order->id }}" name="driver_id" class="form-select form-select-sm" required @disabled($drivers->isEmpty())>
                                    <option value="">{{ $drivers->isEmpty() ? __('No free drivers') : __('Choose driver…') }}</option>
                                    @foreach ($drivers as $p)
                                        <option value="{{ $p->user_id }}">{{ $p->user->full_name }} · {{ $p->motorcycle_plate }} · {{ $p->district?->label() ?? __('Area not set') }}</option>
                                    @endforeach
                                </select>
                                <button class="btn btn-sm btn-mdms text-nowrap" type="submit" @disabled($drivers->isEmpty())><i class="bi bi-person-check" aria-hidden="true"></i> {{ $mode === 'assign' ? __('Assign') : __('Reassign') }}</button>
                            </form>
                        </td>
                    @endif
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endif
