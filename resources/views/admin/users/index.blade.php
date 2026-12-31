@extends('layouts.dashboard')

@section('title', __('Users'))

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
        <div>
            <h1 class="page-title mb-1"><i class="bi bi-people page-ico" aria-hidden="true"></i>{{ __('Users') }}</h1>
            <p class="page-sub">{{ __('Every account on the platform. Blocked users are signed out immediately.') }}</p>
        </div>
        <form method="GET" class="d-flex gap-2" role="search">
            @if (! empty($filters['role']))<input type="hidden" name="role" value="{{ $filters['role'] }}">@endif
            <select name="status" class="form-select" aria-label="{{ __('Account status') }}" onchange="this.form.submit()">
                <option value="">{{ __('Any status') }}</option>
                @foreach (\App\Enums\UserStatus::options() as $v => $l)
                    <option value="{{ $v }}" @selected(($filters['status'] ?? null) === $v)>{{ $l }}</option>
                @endforeach
            </select>
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="{{ __('Name, phone, email…') }}" aria-label="{{ __('Search users') }}">
            <button class="btn btn-navy" type="submit"><i class="bi bi-search"></i></button>
        </form>
    </div>

    @error('status') <div class="alert alert-danger">{{ $message }}</div> @enderror

    @php($keep = array_filter(['q' => $filters['q'] ?? null, 'status' => $filters['status'] ?? null]))
    <ul class="nav nav-pills filter-tabs mb-3">
        <li class="nav-item"><a class="nav-link {{ empty($filters['role']) ? 'active' : '' }}" href="{{ route('admin.users.index', $keep) }}"><i class="bi bi-list-ul" aria-hidden="true"></i>{{ __('All') }} <span class="tab-count">{{ $counts->sum() }}</span></a></li>
        @foreach (\App\Enums\UserRole::cases() as $role)
            <li class="nav-item">
                <a class="nav-link {{ ($filters['role'] ?? null) === $role->value ? 'active' : '' }}" href="{{ route('admin.users.index', $keep + ['role' => $role->value]) }}">
                    <i class="bi {{ $role->icon() }}" aria-hidden="true"></i>{{ __($role->englishLabel().'s') }} <span class="tab-count">{{ $counts[$role->value] ?? 0 }}</span>
                </a>
            </li>
        @endforeach
    </ul>

    <div class="d-card">
        @if ($users->isEmpty())
            <div class="empty-state"><i class="bi bi-people"></i>{{ __('No users match this filter.') }}</div>
        @else
            <div class="table-responsive">
                <table class="table d-table">
                    <thead>
                    <tr><th>{{ __('Name') }}</th><th>{{ __('Phone') }}</th><th>{{ __('Role') }}</th><th class="num">{{ __('Orders') }}</th><th>{{ __('Status') }}</th><th>{{ __('Joined') }}</th><th class="text-end">{{ __('Actions') }}</th></tr>
                    </thead>
                    <tbody>
                    @foreach ($users as $u)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $u->full_name }}</div>
                                <div class="small text-body-secondary">{{ $u->email ?? '—' }}</div>
                            </td>
                            <td><a href="tel:{{ $u->phone }}">{{ $u->phone }}</a></td>
                            <td><span class="st-badge info"><i class="bi {{ $u->role->icon() }}" aria-hidden="true"></i>{{ $u->role->label() }}</span></td>
                            <td class="num">{{ $u->orders_count }}</td>
                            <td>@include('partials.status-badge', ['status' => $u->status])</td>
                            <td class="small text-body-secondary">{{ $u->created_at->translatedFormat('j M Y') }}</td>
                            <td class="text-end text-nowrap">
                                @if ($u->is(auth()->user()))
                                    <span class="small text-body-secondary">{{ __('You') }}</span>
                                @else
                                    <form method="POST" action="{{ route('admin.users.status', $u) }}" class="d-inline">
                                        @csrf @method('PATCH')
                                        @if ($u->status->value === 'blocked')
                                            <input type="hidden" name="status" value="active">
                                            <button class="btn btn-sm btn-outline-success" type="submit"><i class="bi bi-unlock"></i> {{ __('Unblock') }}</button>
                                        @else
                                            <input type="hidden" name="status" value="blocked">
                                            <button class="btn btn-sm btn-outline-danger" type="submit"
                                                    data-confirm="{{ __('Block :name? They will be signed out immediately.', ['name' => $u->full_name]) }}"
                                                    onclick="return confirm(this.dataset.confirm)">
                                                <i class="bi bi-slash-circle"></i> {{ __('Block') }}
                                            </button>
                                        @endif
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
    <div class="mt-3">{{ $users->links() }}</div>
@endsection
