@extends('layouts.dashboard')

@section('title', 'Users')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
        <div>
            <h1 class="page-title mb-1">Users</h1>
            <p class="page-sub">Every account on the platform. Blocked users are signed out immediately.</p>
        </div>
        <form method="GET" class="d-flex gap-2" role="search">
            @if (! empty($filters['role']))<input type="hidden" name="role" value="{{ $filters['role'] }}">@endif
            <select name="status" class="form-select" aria-label="Account status" onchange="this.form.submit()">
                <option value="">Any status</option>
                @foreach (\App\Enums\UserStatus::options() as $v => $l)
                    <option value="{{ $v }}" @selected(($filters['status'] ?? null) === $v)>{{ $l }}</option>
                @endforeach
            </select>
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="Name, phone, email…" aria-label="Search users">
            <button class="btn btn-navy" type="submit"><i class="bi bi-search"></i></button>
        </form>
    </div>

    @error('status') <div class="alert alert-danger">{{ $message }}</div> @enderror

    @php($keep = array_filter(['q' => $filters['q'] ?? null, 'status' => $filters['status'] ?? null]))
    <ul class="nav nav-pills filter-tabs mb-3">
        <li class="nav-item"><a class="nav-link {{ empty($filters['role']) ? 'active' : '' }}" href="{{ route('admin.users.index', $keep) }}">All <span class="tab-count">{{ $counts->sum() }}</span></a></li>
        @foreach (\App\Enums\UserRole::cases() as $role)
            <li class="nav-item">
                <a class="nav-link {{ ($filters['role'] ?? null) === $role->value ? 'active' : '' }}" href="{{ route('admin.users.index', $keep + ['role' => $role->value]) }}">
                    {{ $role->label() }}s <span class="tab-count">{{ $counts[$role->value] ?? 0 }}</span>
                </a>
            </li>
        @endforeach
    </ul>

    <div class="d-card">
        @if ($users->isEmpty())
            <div class="empty-state"><i class="bi bi-people"></i>No users match this filter.</div>
        @else
            <div class="table-responsive">
                <table class="table d-table">
                    <thead>
                    <tr><th>Name</th><th>Phone</th><th>Role</th><th class="num">Orders</th><th>Status</th><th>Joined</th><th class="text-end">Actions</th></tr>
                    </thead>
                    <tbody>
                    @foreach ($users as $u)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $u->full_name }}</div>
                                <div class="small text-body-secondary">{{ $u->email ?? '—' }}</div>
                            </td>
                            <td><a href="tel:{{ $u->phone }}">{{ $u->phone }}</a></td>
                            <td><span class="st-badge info">{{ $u->role->label() }}</span></td>
                            <td class="num">{{ $u->orders_count }}</td>
                            <td><span class="st-badge {{ $u->status->badge() }}">{{ $u->status->label() }}</span></td>
                            <td class="small text-body-secondary">{{ $u->created_at->format('j M Y') }}</td>
                            <td class="text-end text-nowrap">
                                @if ($u->is(auth()->user()))
                                    <span class="small text-body-secondary">You</span>
                                @else
                                    <form method="POST" action="{{ route('admin.users.status', $u) }}" class="d-inline">
                                        @csrf @method('PATCH')
                                        @if ($u->status->value === 'blocked')
                                            <input type="hidden" name="status" value="active">
                                            <button class="btn btn-sm btn-outline-success" type="submit"><i class="bi bi-unlock"></i> Unblock</button>
                                        @else
                                            <input type="hidden" name="status" value="blocked">
                                            <button class="btn btn-sm btn-outline-danger" type="submit"
                                                    data-confirm="Block {{ $u->full_name }}? They will be signed out immediately."
                                                    onclick="return confirm(this.dataset.confirm)">
                                                <i class="bi bi-slash-circle"></i> Block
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
