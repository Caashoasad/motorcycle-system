@extends('layouts.dashboard')

@section('title', __('Driver dashboard'))

@php
    $profile = $user->driverProfile;
    $cur = config('mdms.currency.symbol');
    $approved = $profile?->verification_status === \App\Enums\ApprovalStatus::Approved;
    $hasWork = $newJobs->isNotEmpty() || $currentJobs->isNotEmpty();
    // A driver with any open job counts as on a job, even before accepting it.
    $availability = $hasWork ? 'busy' : $profile?->availability?->value;
@endphp

@section('content')
    @if (! $profile)
        <div class="alert alert-warning">{{ __('No driver profile found for this account. Please contact support.') }}</div>
    @else
        <div class="d-flex flex-wrap align-items-end gap-3 mb-4">
            <div>
                <h1 class="page-title"><i class="bi bi-scooter page-ico" aria-hidden="true"></i>{{ __('Hi :name', ['name' => \Illuminate\Support\Str::before(trim($user->full_name), ' ') ?: $user->full_name]) }}</h1>
                <p class="page-sub">{{ $profile->motorcycle_model ?? __('Motorcycle') }}, {{ $profile->motorcycle_plate }}</p>
                <div class="mt-2">@include('driver.partials.gps')</div>
            </div>

            {{-- Online / offline switch --}}
            @if ($approved)
                <form method="POST" action="{{ route('driver.availability') }}" class="ms-md-auto">
                    @csrf @method('PATCH')
                    <input type="hidden" name="availability" value="{{ $availability === 'offline' ? 'available' : 'offline' }}">
                    <div class="avail-card avail-{{ $availability }}">
                        <span class="avail-ico"><i class="bi {{ $availability === 'available' ? 'bi-broadcast' : ($availability === 'busy' ? 'bi-scooter' : 'bi-moon-stars') }}" aria-hidden="true"></i></span>
                        <div class="lh-sm">
                            <div class="fw-semibold">{{ $availability === 'available' ? __('Online') : ($availability === 'busy' ? __('On a job') : __('Offline')) }}</div>
                            <div class="small text-body-secondary">
                                {{ $availability === 'available' ? __('You can receive new jobs') : ($availability === 'busy' ? __('Finish your job to get more') : __('You won\'t receive jobs')) }}
                            </div>
                        </div>
                        @if ($availability !== 'busy')
                            <button class="btn btn-sm {{ $availability === 'offline' ? 'btn-mdms' : 'btn-outline-secondary' }} ms-3" type="submit"><i class="bi bi-power me-1" aria-hidden="true"></i>
                                {{ $availability === 'offline' ? __('Go online') : __('Go offline') }}
                            </button>
                        @endif
                    </div>
                </form>
            @endif
        </div>

        @if ($profile->verification_status === \App\Enums\ApprovalStatus::Pending)
            <div class="alert alert-warning d-flex gap-2">
                <i class="bi bi-hourglass-split fs-5"></i>
                <div><strong>{{ __('Verification pending.') }}</strong> {{ __('An admin is reviewing your licence and motorcycle details. You can take deliveries once approved.') }}</div>
            </div>
        @elseif ($profile->verification_status === \App\Enums\ApprovalStatus::Rejected)
            <div class="alert alert-danger d-flex gap-2">
                <i class="bi bi-x-circle fs-5"></i>
                <div><strong>{{ __('Verification rejected.') }}</strong> {{ __('Please contact support to update your details.') }}</div>
            </div>
        @endif

        {{-- Today --}}
        <div class="row g-3 mb-4">
            @foreach ([
                ['bi-check2-all', __('Delivered today'), number_format($todayCount)],
                ['bi-cash-coin', __('Delivery fees today'), $cur.number_format($todayFees, 2)],
                ['bi-signpost-2', __('Distance today'), number_format($todayKm, 1).' km'],
                ['bi-trophy', __('All-time deliveries'), number_format($totalDelivered)],
            ] as [$icon, $label, $value])
                <div class="col-6 col-xl-3">
                    <div class="d-card kpi">
                        <div class="kpi-top"><span class="kpi-name">{{ $label }}</span><span class="kpi-ico"><i class="bi {{ $icon }}"></i></span></div>
                        <div class="kpi-num" style="font-size:1.5rem">{{ $value }}</div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="row g-4">
            <div class="col-xl-8">
                @if ($newJobs->isNotEmpty())
                    <h2 class="h6 fw-semibold mb-3" style="color: var(--d-heading)"><i class="bi bi-bell-fill text-mdms-orange me-1"></i> {{ __('New jobs for you') }}</h2>
                    <div class="d-grid gap-3 mb-4">
                        @foreach ($newJobs as $delivery) @include('driver.partials.job-card') @endforeach
                    </div>
                @endif

                @if ($currentJobs->isNotEmpty())
                    <h2 class="h6 fw-semibold mb-3" style="color: var(--d-heading)"><i class="bi bi-scooter text-mdms-orange me-1"></i> {{ __('Current job') }}</h2>
                    <div class="d-grid gap-3 mb-4">
                        @foreach ($currentJobs as $delivery) @include('driver.partials.job-card') @endforeach
                    </div>
                @endif

                @unless ($hasWork)
                    <div class="d-card empty-state py-5">
                        <i class="bi {{ $availability === 'available' ? 'bi-broadcast' : 'bi-moon-stars' }}"></i>
                        @if (! $approved)
                            {{ __('Jobs appear here once your profile is verified.') }}
                        @elseif ($availability === 'available')
                            {{ __('You\'re online. New jobs from the dispatcher will appear here.') }}
                        @else
                            {{ __('You\'re offline. Go online to start receiving jobs.') }}
                        @endif
                    </div>
                @endunless
            </div>

            <div class="col-xl-4">
                <div class="d-card mb-3">
                    <div class="d-card-head pb-2">
                        <div><h2 class="d-card-title"><i class="bi bi-clock-history" aria-hidden="true"></i>{{ __('Recent deliveries') }}</h2></div>
                        <a href="{{ route('driver.deliveries.index') }}" class="ms-auto small fw-semibold">{{ __('All') }}</a>
                    </div>
                    @forelse ($recent as $d)
                        <a href="{{ route('driver.deliveries.show', $d) }}" class="list-row text-decoration-none text-reset">
                            <span class="list-ico"><i class="bi bi-check2"></i></span>
                            <div class="flex-grow-1 min-w-0">
                                <div class="fw-semibold small text-truncate">{{ $d->order->order_number }}</div>
                                <div class="small text-body-secondary">{{ $d->delivered_at?->translatedFormat('j M, H:i') ?? $d->updated_at->translatedFormat('j M, H:i') }}</div>
                            </div>
                            <span class="price small">{{ $cur }}{{ number_format((float) $d->order->driver_earnings, 2) }}</span>
                        </a>
                    @empty
                        <div class="empty-state"><i class="bi bi-clock-history"></i>{{ __('No completed deliveries yet.') }}</div>
                    @endforelse
                </div>

                <div class="d-card">
                    <div class="d-card-body">
                        <h2 class="d-card-title mb-3"><i class="bi bi-person-vcard" aria-hidden="true"></i>{{ __('Your profile') }}</h2>
                        <dl class="row small mb-0">
                            <dt class="col-5 fw-normal text-body-secondary"><i class="bi bi-patch-check" aria-hidden="true"></i>{{ __('Verification') }}</dt>
                            <dd class="col-7">@include('partials.status-badge', ['status' => $profile->verification_status])</dd>
                            <dt class="col-5 fw-normal text-body-secondary"><i class="bi bi-person-vcard" aria-hidden="true"></i>{{ __('Licence') }}</dt>
                            <dd class="col-7">{{ $profile->license_number }}</dd>
                            <dt class="col-5 fw-normal text-body-secondary"><i class="bi bi-123" aria-hidden="true"></i>{{ __('Plate') }}</dt>
                            <dd class="col-7">{{ $profile->motorcycle_plate }}</dd>
                            <dt class="col-5 fw-normal text-body-secondary"><i class="bi bi-geo-alt" aria-hidden="true"></i>{{ __('Working area') }}</dt>
                            <dd class="col-7">{{ $profile->district?->label() ?? __('Area not set') }}</dd>
                            <dt class="col-5 fw-normal text-body-secondary"><i class="bi bi-telephone" aria-hidden="true"></i>{{ __('Phone') }}</dt>
                            <dd class="col-7 mb-0">{{ $user->phone ?? '—' }}</dd>
                        </dl>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection
