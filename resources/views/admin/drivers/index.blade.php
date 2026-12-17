@extends('layouts.dashboard')

@section('title', 'Drivers')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
        <div>
            <h1 class="page-title mb-1">Drivers</h1>
            <p class="page-sub">Verify driver registrations and see who's on the road.</p>
        </div>
        <form method="GET" class="d-flex gap-2" role="search">
            @if (! empty($filters['status']))<input type="hidden" name="status" value="{{ $filters['status'] }}">@endif
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="Name, phone, licence, plate…" aria-label="Search drivers">
            <button class="btn btn-navy" type="submit"><i class="bi bi-search"></i></button>
        </form>
    </div>

    @include('admin.partials.status-tabs', [
        'route' => 'admin.drivers.index', 'counts' => $counts, 'current' => $filters['status'] ?? null,
        'extra' => array_filter(['q' => $filters['q'] ?? null]),
    ])

    <div class="d-card">
        @if ($drivers->isEmpty())
            <div class="empty-state"><i class="bi bi-person-badge"></i>No drivers match this filter.</div>
        @else
            <div class="table-responsive">
                <table class="table d-table">
                    <thead>
                    <tr><th>Driver</th><th>Licence</th><th>Motorcycle</th><th>Working area</th><th>Verification</th><th>Availability</th><th>Registered</th><th class="text-end">Actions</th></tr>
                    </thead>
                    <tbody>
                    @foreach ($drivers as $d)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $d->user->full_name }}</div>
                                <div class="small"><a href="tel:{{ $d->user->phone }}">{{ $d->user->phone }}</a></div>
                            </td>
                            <td><code>{{ $d->license_number }}</code></td>
                            <td>
                                <span class="fw-semibold">{{ $d->motorcycle_plate }}</span>
                                <div class="small text-body-secondary">{{ $d->motorcycle_model ?? '—' }}</div>
                            </td>
                            <td class="small fw-semibold">{{ $d->district?->label() ?? 'Area not set' }}</td>
                            <td><span class="st-badge {{ $d->verification_status->badge() }}">{{ $d->verification_status->label() }}</span></td>
                            <td><span class="st-badge {{ $d->availability->badge() }}">{{ $d->availability->label() }}</span></td>
                            <td class="small text-body-secondary">{{ $d->created_at->format('j M Y') }}</td>
                            <td class="text-end text-nowrap">
                                @if ($d->verification_status->value !== 'approved')
                                    <form method="POST" action="{{ route('admin.drivers.approve', $d) }}" class="d-inline">
                                        @csrf @method('PATCH')
                                        <button class="btn btn-sm btn-success" type="submit"><i class="bi bi-check-lg"></i> Approve</button>
                                    </form>
                                @endif
                                @if ($d->verification_status->value !== 'rejected')
                                    <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#rejectModal"
                                            data-action="{{ route('admin.drivers.reject', $d) }}" data-name="{{ $d->user->full_name }}">
                                        <i class="bi bi-x-lg"></i> {{ $d->verification_status->value === 'approved' ? 'Revoke' : 'Reject' }}
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
    <div class="mt-3">{{ $drivers->links() }}</div>

    @include('admin.partials.reject-modal')
@endsection
