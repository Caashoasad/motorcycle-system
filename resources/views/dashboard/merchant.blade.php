@extends('layouts.dashboard')

@section('title', __('Merchant dashboard'))

@section('content')
    @if (! $shop)
        <div class="alert alert-warning">{{ __('No business profile found for this account. Please contact support.') }}</div>
    @else
        @if ($shop->status === \App\Enums\ApprovalStatus::Pending)
            <div class="alert alert-warning d-flex gap-2">
                <i class="bi bi-hourglass-split fs-5"></i>
                <div><strong>{{ __('Approval pending.') }}</strong> {{ __('Your business becomes visible to customers once an admin approves it.') }}</div>
            </div>
        @elseif ($shop->status === \App\Enums\ApprovalStatus::Rejected)
            <div class="alert alert-danger d-flex gap-2">
                <i class="bi bi-x-circle fs-5"></i>
                <div><strong>{{ __('Application rejected.') }}</strong> {{ __('Please contact support.') }}</div>
            </div>
        @endif

        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
            <div>
                <h1 class="page-title mb-1"><i class="bi bi-shop page-ico" aria-hidden="true"></i>{{ $shop->shop_name }}</h1>
                <p class="page-sub">{{ __('Your orders and sales at a glance.') }}</p>
            </div>
        </div>

        @include('partials.quick-links', ['links' => [
            [route('merchant.orders.index'), 'bi-receipt', __('Open orders'), $newOrders],
            [route('merchant.products.create'), 'bi-plus-circle', __('Add product')],
            [route('merchant.products.index'), 'bi-box-seam', __('Manage products')],
            [route('merchant.profile.edit'), 'bi-shop-window', __('Shop profile')],
        ]])

        <div class="row g-3 mb-3">
            @foreach ([
                ['bi-inbox', __('New orders'), $newOrders, __('Waiting for you to confirm'), $newOrders > 0],
                ['bi-fire', __('Being prepared'), $inKitchen, __('Confirmed or preparing'), false],
                ['bi-receipt', __('Orders today'), $ordersToday, __('All statuses'), false],
                ['bi-cash-stack', __('Sales this month'), config('mdms.currency.symbol').number_format($monthSales, 2), __('Delivered items, before delivery fees'), false],
                ['bi-star', __('Customer rating'), $rating ? number_format((float) $rating, 1).' / 5' : '—', $rating ? __('Average of all reviews') : __('No reviews yet'), false],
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
                    <div class="d-card-head"><h2 class="d-card-title"><i class="bi bi-receipt" aria-hidden="true"></i>{{ __('Recent orders') }}</h2></div>
                    @if ($recentOrders->isEmpty())
                        <div class="empty-state"><i class="bi bi-receipt"></i>{{ __('No orders yet. They appear here as customers place them.') }}</div>
                    @else
                        <div class="table-responsive">
                            <table class="table d-table">
                                <thead><tr><th>{{ __('Order') }}</th><th>{{ __('Customer') }}</th><th>{{ __('Status') }}</th><th class="num">{{ __('Items total') }}</th><th>{{ __('Placed') }}</th></tr></thead>
                                <tbody>
                                @foreach ($recentOrders as $order)
                                    <tr>
                                        <td class="fw-semibold text-nowrap">{{ $order->order_number }}</td>
                                        <td>{{ $order->customer?->full_name ?? '—' }}</td>
                                        <td>@include('partials.status-badge', ['status' => $order->status])</td>
                                        <td class="num">{{ config('mdms.currency.symbol') }}{{ number_format((float) $order->subtotal, 2) }}</td>
                                        <td class="small text-nowrap">{{ $order->created_at->translatedFormat('j M, H:i') }}</td>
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
                    <h2 class="d-card-title mb-3"><i class="bi bi-shop" aria-hidden="true"></i>{{ __('Shop details') }}</h2>
                    <dl class="row mb-0">
                        <dt class="col-5 text-body-secondary fw-normal"><i class="bi bi-activity" aria-hidden="true"></i>{{ __('Status') }}</dt>
                        <dd class="col-7">@include('partials.status-badge', ['status' => $shop->status])</dd>
                        <dt class="col-5 text-body-secondary fw-normal"><i class="bi bi-tag" aria-hidden="true"></i>{{ __('Type') }}</dt>
                        <dd class="col-7">{{ $shop->shop_type->label() }}</dd>
                        <dt class="col-5 text-body-secondary fw-normal"><i class="bi bi-geo-alt" aria-hidden="true"></i>{{ __('Address') }}</dt>
                        <dd class="col-7">{{ $shop->address }}</dd>
                        <dt class="col-5 text-body-secondary fw-normal"><i class="bi bi-pin-map" aria-hidden="true"></i>{{ __('Location') }}</dt>
                        <dd class="col-7 mb-0">
                            @if ($shop->latitude && $shop->longitude)
                                <a href="https://www.openstreetmap.org/?mlat={{ $shop->latitude }}&mlon={{ $shop->longitude }}#map=17/{{ $shop->latitude }}/{{ $shop->longitude }}"
                                   target="_blank" rel="noopener">{{ $shop->latitude }}, {{ $shop->longitude }}</a>
                            @else
                                <span class="text-body-secondary">{{ __('Not set') }}</span>
                            @endif
                        </dd>
                    </dl>
                    <p class="small text-body-secondary mt-3 mb-3">{{ trans_choice(':count product in your catalogue|:count products in your catalogue', $productCount) }}</p>
                    <a href="{{ route('merchant.profile.edit') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-shop-window me-1"></i> {{ __('Edit shop profile') }}</a>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection
