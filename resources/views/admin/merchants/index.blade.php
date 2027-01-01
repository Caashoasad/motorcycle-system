@extends('layouts.dashboard')

@section('title', __('Merchants'))

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
        <div>
            <h1 class="page-title mb-1"><i class="bi bi-shop page-ico" aria-hidden="true"></i>{{ __('Merchants') }}</h1>
            <p class="page-sub">{{ __('Approve restaurants and shops. Only approved merchants are visible to customers.') }}</p>
        </div>
        <form method="GET" class="d-flex gap-2" role="search">
            @foreach (['status'] as $k)
                @if (! empty($filters[$k]))<input type="hidden" name="{{ $k }}" value="{{ $filters[$k] }}">@endif
            @endforeach
            <select name="type" class="form-select" aria-label="{{ __('Business type') }}" onchange="this.form.submit()">
                <option value="">{{ __('All types') }}</option>
                @foreach (\App\Enums\ShopType::options() as $v => $l)
                    <option value="{{ $v }}" @selected(($filters['type'] ?? null) === $v)>{{ $l }}</option>
                @endforeach
            </select>
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="{{ __('Shop, owner, phone…') }}" aria-label="{{ __('Search merchants') }}">
            <button class="btn btn-navy" type="submit"><i class="bi bi-search"></i></button>
        </form>
    </div>

    @include('admin.partials.status-tabs', [
        'route' => 'admin.merchants.index', 'counts' => $counts, 'current' => $filters['status'] ?? null,
        'extra' => array_filter(['q' => $filters['q'] ?? null, 'type' => $filters['type'] ?? null]),
    ])

    <div class="d-card">
        @if ($merchants->isEmpty())
            <div class="empty-state"><i class="bi bi-shop"></i>{{ __('No merchants match this filter.') }}</div>
        @else
            <div class="table-responsive">
                <table class="table d-table">
                    <thead>
                    <tr><th>{{ __('Business') }}</th><th>{{ __('Owner') }}</th><th>{{ __('Address') }}</th><th class="num">{{ __('Products') }}</th><th>{{ __('Status') }}</th><th class="text-end">{{ __('Actions') }}</th></tr>
                    </thead>
                    <tbody>
                    @foreach ($merchants as $m)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $m->shop_name }}</div>
                                <span class="st-badge info"><i class="bi {{ $m->shop_type->icon() }}" aria-hidden="true"></i>{{ $m->shop_type->label() }}</span>
                            </td>
                            <td>
                                {{ $m->owner?->full_name }}
                                <div class="small"><a href="tel:{{ $m->owner?->phone }}">{{ $m->owner?->phone }}</a></div>
                            </td>
                            <td class="small" style="max-width: 240px">
                                {{ \Illuminate\Support\Str::limit($m->address, 70) }}
                                @if ($m->latitude && $m->longitude)
                                    <div><a href="https://www.openstreetmap.org/?mlat={{ $m->latitude }}&mlon={{ $m->longitude }}#map=17/{{ $m->latitude }}/{{ $m->longitude }}"
                                            target="_blank" rel="noopener"><i class="bi bi-map me-1"></i>{{ __('Map') }}</a></div>
                                @endif
                            </td>
                            <td class="num">{{ $m->products_count }}</td>
                            <td>@include('partials.status-badge', ['status' => $m->status])</td>
                            <td class="text-end text-nowrap">
                                @if ($m->status->value !== 'approved')
                                    <form method="POST" action="{{ route('admin.merchants.approve', $m) }}" class="d-inline">
                                        @csrf @method('PATCH')
                                        <button class="btn btn-sm btn-success" type="submit"><i class="bi bi-check-lg"></i> {{ __('Approve') }}</button>
                                    </form>
                                @endif
                                @if ($m->status->value !== 'rejected')
                                    <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#rejectModal"
                                            data-action="{{ route('admin.merchants.reject', $m) }}" data-name="{{ $m->shop_name }}">
                                        <i class="bi bi-x-lg"></i> {{ $m->status->value === 'approved' ? __('Suspend') : __('Reject') }}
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
    <div class="mt-3">{{ $merchants->links() }}</div>

    @include('admin.partials.reject-modal')
@endsection
