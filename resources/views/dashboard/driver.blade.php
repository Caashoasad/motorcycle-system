@extends('layouts.dashboard')

@section('title', 'Driver dashboard')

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
        <div class="alert alert-warning">No driver profile found for this account. Please contact support.</div>
    @else
        <div class="d-flex flex-wrap align-items-end gap-3 mb-4">
            <div>
                <div class="page-eyebrow">Driver</div>
                <h1 class="page-title">Hi {{ \Illuminate\Support\Str::before(trim($user->full_name), ' ') ?: $user->full_name }}</h1>
                <p class="page-sub">{{ $profile->motorcycle_model ?? 'Motorcycle' }} · {{ $profile->motorcycle_plate }}</p>
                <div class="mt-2">@include('driver.partials.gps')</div>
            </div>

            {{-- Online / offline switch --}}
            @if ($approved)
                <form method="POST" action="{{ route('driver.availability') }}" class="ms-md-auto">
                    @csrf @method('PATCH')
                    <input type="hidden" name="availability" value="{{ $availability === 'offline' ? 'available' : 'offline' }}">
                    <div class="avail-card avail-{{ $availability }}">
                        <span class="avail-dot" aria-hidden="true"></span>
                        <div class="lh-sm">
                            <div class="fw-semibold">{{ $availability === 'available' ? 'Online' : ($availability === 'busy' ? 'On a job' : 'Offline') }}</div>
                            <div class="small text-body-secondary">
                                {{ $availability === 'available' ? 'You can receive new jobs' : ($availability === 'busy' ? 'Finish your job to get more' : 'You won\'t receive jobs') }}
                            </div>
                        </div>
                        @if ($availability !== 'busy')
                            <button class="btn btn-sm {{ $availability === 'offline' ? 'btn-mdms' : 'btn-outline-secondary' }} ms-3" type="submit">
                                {{ $availability === 'offline' ? 'Go online' : 'Go offline' }}
                            </button>
                        @endif
                    </div>
                </form>
            @endif
        </div>

        @if ($profile->verification_status === \App\Enums\ApprovalStatus::Pending)
            <div class="alert alert-warning d-flex gap-2">
                <i class="bi bi-hourglass-split fs-5"></i>
                <div><strong>Verification pending.</strong> An admin is reviewing your licence and motorcycle details. You can take deliveries once approved.</div>
            </div>
        @elseif ($profile->verification_status === \App\Enums\ApprovalStatus::Rejected)
            <div class="alert alert-danger d-flex gap-2">
                <i class="bi bi-x-circle fs-5"></i>
                <div><strong>Verification rejected.</strong> Please contact support to update your details.</div>
            </div>
        @endif

        {{-- Today --}}
        <div class="row g-3 mb-4">
            @foreach ([
                ['bi-check2-all', 'Delivered today', number_format($todayCount)],
                ['bi-cash-coin', 'Delivery fees today', $cur.number_format($todayFees, 2)],
                ['bi-signpost-2', 'Distance today', number_format($todayKm, 1).' km'],
                ['bi-trophy', 'All-time deliveries', number_format($totalDelivered)],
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
                    <h2 class="h6 fw-semibold mb-3" style="color: var(--d-heading)"><i class="bi bi-bell-fill text-mdms-orange me-1"></i> New jobs for you</h2>
                    <div class="d-grid gap-3 mb-4">
                        @foreach ($newJobs as $delivery) @include('driver.partials.job-card') @endforeach
                    </div>
                @endif

                @if ($currentJobs->isNotEmpty())
                    <h2 class="h6 fw-semibold mb-3" style="color: var(--d-heading)"><i class="bi bi-scooter text-mdms-orange me-1"></i> Current job</h2>
                    <div class="d-grid gap-3 mb-4">
                        @foreach ($currentJobs as $delivery) @include('driver.partials.job-card') @endforeach
                    </div>
                @endif

                @unless ($hasWork)
                    <div class="d-card empty-state py-5">
                        <i class="bi {{ $availability === 'available' ? 'bi-broadcast' : 'bi-moon-stars' }}"></i>
                        @if (! $approved)
                            Jobs appear here once your profile is verified.
                        @elseif ($availability === 'available')
                            You're online. New jobs from the dispatcher will appear here.
                        @else
                            You're offline. Go online to start receiving jobs.
                        @endif
                    </div>
                @endunless
            </div>

            <div class="col-xl-4">
                <div class="d-card mb-3">
                    <div class="d-card-head pb-2">
                        <div><h2 class="d-card-title">Recent deliveries</h2></div>
                        <a href="{{ route('driver.deliveries.index') }}" class="ms-auto small fw-semibold">All</a>
                    </div>
                    @forelse ($recent as $d)
                        <a href="{{ route('driver.deliveries.show', $d) }}" class="list-row text-decoration-none text-reset">
                            <span class="list-ico"><i class="bi bi-check2"></i></span>
                            <div class="flex-grow-1 min-w-0">
                                <div class="fw-semibold small text-truncate">{{ $d->order->order_number }}</div>
                                <div class="small text-body-secondary">{{ $d->delivered_at?->format('j M, H:i') ?? $d->updated_at->format('j M, H:i') }}</div>
                            </div>
                            <span class="price small">{{ $cur }}{{ number_format((float) $d->order->driver_earnings, 2) }}</span>
                        </a>
                    @empty
                        <div class="empty-state"><i class="bi bi-clock-history"></i>No completed deliveries yet.</div>
                    @endforelse
                </div>

                <div class="d-card">
                    <div class="d-card-body">
                        <h2 class="d-card-title mb-3">Your profile</h2>
                        <dl class="row small mb-0">
                            <dt class="col-5 fw-normal text-body-secondary">Verification</dt>
                            <dd class="col-7"><span class="st-badge {{ $profile->verification_status->badge() }}">{{ $profile->verification_status->label() }}</span></dd>
                            <dt class="col-5 fw-normal text-body-secondary">Licence</dt>
                            <dd class="col-7">{{ $profile->license_number }}</dd>
                            <dt class="col-5 fw-normal text-body-secondary">Plate</dt>
                            <dd class="col-7">{{ $profile->motorcycle_plate }}</dd>
                            <dt class="col-5 fw-normal text-body-secondary">Working area</dt>
                            <dd class="col-7">{{ $profile->district?->label() ?? 'Area not set' }}</dd>
                            <dt class="col-5 fw-normal text-body-secondary">Phone</dt>
                            <dd class="col-7 mb-0">{{ $user->phone ?? '—' }}</dd>
                        </dl>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection
