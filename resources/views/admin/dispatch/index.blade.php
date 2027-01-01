@extends('layouts.dashboard')

@section('title', __('Dispatch board'))

@section('content')
    <div class="mb-4">
        <h1 class="page-title"><i class="bi bi-kanban page-ico" aria-hidden="true"></i>{{ __('Dispatch board') }}</h1>
        <p class="page-sub">{{ __('Give open orders to available drivers and follow every job until it is delivered.') }}</p>
    </div>

    <div class="row g-3 mb-4">
        @foreach ([
            ['bi-inbox', __('Needs a driver'), $needsDriver->count(), $needsDriver->isNotEmpty()],
            ['bi-hourglass-split', __('Waiting for driver to accept'), $awaitingDriver->count(), false],
            ['bi-scooter', __('In progress'), $inProgress->count(), false],
            ['bi-check2-all', __('Delivered today'), $deliveredToday, false],
            ['bi-broadcast', __('Drivers free now'), $drivers->count(), false],
            ['bi-moon-stars', __('Drivers offline'), $driverCounts['offline'] ?? 0, false],
        ] as [$icon, $label, $value, $alert])
            <div class="col-6 col-md-4 col-xl-2">
                <div class="d-card kpi {{ $alert ? 'job-new' : '' }}">
                    <div class="kpi-top"><span class="kpi-name">{{ $label }}</span><span class="kpi-ico"><i class="bi {{ $icon }}"></i></span></div>
                    <div class="kpi-num" style="font-size:1.6rem">{{ number_format($value) }}</div>
                </div>
            </div>
        @endforeach
    </div>

    @if ($drivers->isEmpty() && $needsDriver->isNotEmpty())
        <div class="info-strip attention mb-3"><i class="bi bi-exclamation-triangle"></i>
            {{ __('No driver is online and free right now. Orders will wait here until a driver goes online.') }}</div>
    @endif

    {{-- Needs a driver --}}
    <div class="d-card mb-4">
        <div class="d-card-head pb-2">
            <div><h2 class="d-card-title"><i class="bi bi-inbox" aria-hidden="true"></i>{{ __('Needs a driver') }}</h2><p class="d-card-sub">{{ __('Oldest first. Shop orders appear once the shop confirms them.') }}</p></div>
        </div>
        @include('admin.dispatch.partials.table', ['orders' => $needsDriver, 'mode' => 'assign',
            'empty' => __('Every open order has a driver.')])
    </div>

    {{-- Waiting for acceptance --}}
    <div class="d-card mb-4">
        <div class="d-card-head pb-2">
            <div><h2 class="d-card-title"><i class="bi bi-hourglass-split" aria-hidden="true"></i>{{ __('Waiting for driver to accept') }}</h2><p class="d-card-sub">{{ __('You can give the job to someone else until it is accepted.') }}</p></div>
        </div>
        @include('admin.dispatch.partials.table', ['orders' => $awaitingDriver, 'mode' => 'reassign',
            'empty' => __('No jobs waiting for acceptance.')])
    </div>

    {{-- In progress --}}
    <div class="d-card mb-4">
        <div class="d-card-head pb-2"><div><h2 class="d-card-title"><i class="bi bi-scooter" aria-hidden="true"></i>{{ __('In progress') }}</h2></div></div>
        @include('admin.dispatch.partials.table', ['orders' => $inProgress, 'mode' => 'view',
            'empty' => __('No deliveries on the road.')])
    </div>

    {{-- Waiting for shops --}}
    @if ($awaitingShop->isNotEmpty())
        <div class="d-card">
            <div class="d-card-head pb-2">
                <div><h2 class="d-card-title"><i class="bi bi-shop" aria-hidden="true"></i>{{ __('Waiting for the shop to confirm') }}</h2><p class="d-card-sub">{{ __('These can be dispatched once the shop accepts them.') }}</p></div>
            </div>
            @include('admin.dispatch.partials.table', ['orders' => $awaitingShop, 'mode' => 'view', 'empty' => ''])
        </div>
    @endif
@endsection
