@extends('layouts.dashboard')

@section('title', 'Merchant dashboard')

@section('content')
    @if (! $shop)
        <div class="alert alert-warning">No business profile found for this account. Please contact support.</div>
    @else
        @if ($shop->status === \App\Enums\ApprovalStatus::Pending)
            <div class="alert alert-warning d-flex gap-2">
                <i class="bi bi-hourglass-split fs-5"></i>
                <div><strong>Approval pending.</strong> Your business becomes visible to customers once an admin approves it.</div>
            </div>
        @elseif ($shop->status === \App\Enums\ApprovalStatus::Rejected)
            <div class="alert alert-danger d-flex gap-2">
                <i class="bi bi-x-circle fs-5"></i>
                <div><strong>Application rejected.</strong> Please contact support.</div>
            </div>
        @endif

        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
            <div>
                <h1 class="page-title mb-1">{{ $shop->shop_name }}</h1>
                <p class="page-sub">Your orders and sales at a glance.</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('merchant.products.index') }}" class="btn btn-outline-secondary"><i class="bi bi-box-seam me-1"></i> Manage products</a>
                <a href="{{ route('merchant.orders.index') }}" class="btn btn-mdms"><i class="bi bi-receipt me-1"></i> Open orders</a>
            </div>
        </div>

        <div class="row g-3 mb-3">
            @foreach ([
                ['bi-inbox', 'New orders', $newOrders, 'Waiting for you to confirm', $newOrders > 0],
                ['bi-fire', 'Being prepared', $inKitchen, 'Confirmed or preparing', false],
                ['bi-receipt', 'Orders today', $ordersToday, 'All statuses', false],
                ['bi-cash-stack', 'Sales this month', config('mdms.currency.symbol').number_format($monthSales, 2), 'Delivered items, before delivery fees', false],
                ['bi-star', 'Customer rating', $rating ? number_format((float) $rating, 1).' / 5' : '—', $rating ? 'Average of all reviews' : 'No reviews yet', false],
            ] as [$icon, $label, $value, $note, $alert])
                <div class="col-6 col-md-4 col-xl">
                    <div class="d-card kpi {{ $alert ? 'job-new' : '' }}">
                        <div class="kpi-top"><span class="kpi-name">{{ $label }}</span><span class="kpi-ico"><i class="bi {{ $icon }}"></i></span></div>
                        <div class="kpi-num" style="font-size:1.5rem">{{ $value }}</div>
                        <div class="kpi-note">{{ $note }}</div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="row g-3">
            <div class="col-lg-8">
                <div class="d-card h-100">
                    <div class="d-card-head"><h2 class="d-card-title">Recent orders</h2></div>
                    @if ($recentOrders->isEmpty())
                        <div class="empty-state"><i class="bi bi-receipt"></i>No orders yet. They appear here as customers place them.</div>
                    @else
                        <div class="table-responsive">
                            <table class="table d-table">
                                <thead><tr><th>Order</th><th>Customer</th><th>Status</th><th class="num">Items total</th><th>Placed</th></tr></thead>
                                <tbody>
                                @foreach ($recentOrders as $order)
                                    <tr>
                                        <td class="fw-semibold text-nowrap">{{ $order->order_number }}</td>
                                        <td>{{ $order->customer?->full_name ?? '—' }}</td>
                                        <td><span class="st-badge {{ $order->status->badge() }}">{{ $order->status->label() }}</span></td>
                                        <td class="num">{{ config('mdms.currency.symbol') }}{{ number_format((float) $order->subtotal, 2) }}</td>
                                        <td class="small text-nowrap">{{ $order->created_at->format('j M, H:i') }}</td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
            <div class="col-lg-4">
                <div class="d-card h-100">
                    <div class="d-card-body">
                    <h2 class="d-card-title mb-3">Shop details</h2>
                    <dl class="row mb-0">
                        <dt class="col-4 text-body-secondary fw-normal">Status</dt>
                        <dd class="col-8"><span class="st-badge {{ $shop->status->badge() }}">{{ $shop->status->label() }}</span></dd>
                        <dt class="col-4 text-body-secondary fw-normal">Type</dt>
                        <dd class="col-8">{{ $shop->shop_type->label() }}</dd>
                        <dt class="col-4 text-body-secondary fw-normal">Address</dt>
                        <dd class="col-8">{{ $shop->address }}</dd>
                        <dt class="col-4 text-body-secondary fw-normal">Location</dt>
                        <dd class="col-8 mb-0">
                            @if ($shop->latitude && $shop->longitude)
                                <a href="https://www.openstreetmap.org/?mlat={{ $shop->latitude }}&mlon={{ $shop->longitude }}#map=17/{{ $shop->latitude }}/{{ $shop->longitude }}"
                                   target="_blank" rel="noopener">{{ $shop->latitude }}, {{ $shop->longitude }}</a>
                            @else
                                <span class="text-body-secondary">Not set</span>
                            @endif
                        </dd>
                    </dl>
                    <p class="small text-body-secondary mt-3 mb-3">{{ $productCount }} {{ \Illuminate\Support\Str::plural('product', $productCount) }} in your catalogue</p>
                    <a href="{{ route('merchant.profile.edit') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-shop-window me-1"></i> Edit shop profile</a>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection
