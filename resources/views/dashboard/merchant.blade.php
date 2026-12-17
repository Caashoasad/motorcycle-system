@extends('layouts.dashboard')

@section('title', 'Merchant dashboard')

@section('content')
    @php($shop = $user->merchant)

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

        <div class="row g-3">
            <div class="col-lg-6">
                <div class="mdms-card p-4 h-100">
                    <h2 class="h6 mb-3"><i class="bi bi-shop me-1 text-mdms-orange"></i> {{ $shop->shop_name }}</h2>
                    <dl class="row mb-0">
                        <dt class="col-4 text-muted fw-normal">Status</dt>
                        <dd class="col-8"><span class="badge text-bg-{{ $shop->status->badge() }}">{{ $shop->status->label() }}</span></dd>
                        <dt class="col-4 text-muted fw-normal">Type</dt>
                        <dd class="col-8">{{ $shop->shop_type->label() }}</dd>
                        <dt class="col-4 text-muted fw-normal">Address</dt>
                        <dd class="col-8">{{ $shop->address }}</dd>
                        <dt class="col-4 text-muted fw-normal">Location</dt>
                        <dd class="col-8 mb-0">
                            @if ($shop->latitude && $shop->longitude)
                                <a href="https://www.openstreetmap.org/?mlat={{ $shop->latitude }}&mlon={{ $shop->longitude }}#map=17/{{ $shop->latitude }}/{{ $shop->longitude }}"
                                   target="_blank" rel="noopener">{{ $shop->latitude }}, {{ $shop->longitude }}</a>
                            @else
                                <span class="text-muted">Not set</span>
                            @endif
                        </dd>
                    </dl>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="mdms-card p-4 h-100">
                    @php($newOrders = \App\Models\Order::where('merchant_id', $shop->id)->where('status', 'pending')->count())
                    @php($inKitchen = \App\Models\Order::where('merchant_id', $shop->id)->whereIn('status', ['confirmed', 'preparing'])->count())
                    <h2 class="h6 mb-3"><i class="bi bi-box me-1 text-mdms-orange"></i> Products &amp; orders</h2>
                    <p class="text-muted mb-3">
                        {{ $shop->products()->count() }} product(s) in your catalogue ·
                        <strong class="{{ $newOrders ? 'text-mdms-orange' : '' }}">{{ $newOrders }} new order{{ $newOrders === 1 ? '' : 's' }}</strong>
                        · {{ $inKitchen }} being prepared
                    </p>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('merchant.profile.edit') }}" class="btn btn-outline-secondary"><i class="bi bi-shop-window me-1"></i> Shop profile</a>
                        <a href="{{ route('merchant.orders.index') }}" class="btn btn-mdms"><i class="bi bi-receipt me-1"></i> Open orders</a>
                        <a href="{{ route('merchant.products.index') }}" class="btn btn-outline-secondary"><i class="bi bi-box-seam me-1"></i> Manage products</a>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection
