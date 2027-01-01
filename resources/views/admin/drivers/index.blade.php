@extends('layouts.dashboard')

@section('title', __('Drivers'))

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
        <div>
            <h1 class="page-title mb-1"><i class="bi bi-person-badge page-ico" aria-hidden="true"></i>{{ __('Drivers') }}</h1>
            <p class="page-sub">{{ __('Verify driver registrations and see who\'s on the road.') }}</p>
        </div>
        <form method="GET" class="d-flex gap-2" role="search">
            @if (! empty($filters['status']))<input type="hidden" name="status" value="{{ $filters['status'] }}">@endif
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="{{ __('Name, phone, licence, plate…') }}" aria-label="{{ __('Search drivers') }}">
            <button class="btn btn-navy" type="submit"><i class="bi bi-search"></i></button>
        </form>
    </div>

    @include('admin.partials.status-tabs', [
        'route' => 'admin.drivers.index', 'counts' => $counts, 'current' => $filters['status'] ?? null,
        'extra' => array_filter(['q' => $filters['q'] ?? null]),
    ])

    <div class="d-card">
        @if ($drivers->isEmpty())
            <div class="empty-state"><i class="bi bi-person-badge"></i>{{ __('No drivers match this filter.') }}</div>
        @else
            <div class="table-responsive">
                <table class="table d-table">
                    <thead>
                    <tr><th>{{ __('Driver') }}</th><th>{{ __('Licence') }}</th><th>{{ __('Motorcycle') }}</th><th>{{ __('Working area') }}</th><th>{{ __('Verification') }}</th><th>{{ __('Availability') }}</th><th>{{ __('Registered') }}</th><th class="text-end">{{ __('Actions') }}</th></tr>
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
                            <td class="small fw-semibold">{{ $d->district?->label() ?? __('Area not set') }}</td>
                            <td>@include('partials.status-badge', ['status' => $d->verification_status])</td>
                            <td>@include('partials.status-badge', ['status' => $d->availability])</td>
                            <td class="small text-body-secondary">{{ $d->created_at->translatedFormat('j M Y') }}</td>
                            <td class="text-end text-nowrap">
                                @if ($d->verification_status->value !== 'approved')
                                    <form method="POST" action="{{ route('admin.drivers.approve', $d) }}" class="d-inline">
                                        @csrf @method('PATCH')
                                        <button class="btn btn-sm btn-success" type="submit"><i class="bi bi-check-lg"></i> {{ __('Approve') }}</button>
                                    </form>
                                @endif
                                @if ($d->verification_status->value !== 'rejected')
                                    <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#rejectModal"
                                            data-action="{{ route('admin.drivers.reject', $d) }}" data-name="{{ $d->user->full_name }}">
                                        <i class="bi bi-x-lg"></i> {{ $d->verification_status->value === 'approved' ? __('Revoke') : __('Reject') }}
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
