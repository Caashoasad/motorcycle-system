@extends('layouts.dashboard')

@section('title', 'Activity log')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <h1 class="page-title mb-1">Activity log</h1>
            <p class="page-sub">Every admin sign-in and action, newest first.</p>
        </div>
        <form method="GET" class="d-flex gap-2" role="search">
            <input type="search" name="q" value="{{ $q }}" class="form-control" placeholder="Action or description…" aria-label="Search activity">
            <button class="btn btn-navy" type="submit"><i class="bi bi-search"></i></button>
        </form>
    </div>

    <div class="d-card">
        @if ($logs->isEmpty())
            <div class="empty-state"><i class="bi bi-journal-text"></i>No activity recorded{{ $q !== '' ? ' for this search' : '' }}.</div>
        @else
            <div class="table-responsive">
                <table class="table d-table">
                    <thead><tr><th>When</th><th>Admin</th><th>Action</th><th>Details</th><th>IP</th></tr></thead>
                    <tbody>
                    @foreach ($logs as $log)
                        <tr>
                            <td class="small text-nowrap">{{ $log->created_at->format('j M Y, H:i') }}</td>
                            <td>{{ $log->admin?->full_name ?? '—' }}</td>
                            <td><code>{{ $log->action }}</code></td>
                            <td class="small">{{ $log->description }}</td>
                            <td class="small text-body-secondary">{{ $log->ip_address }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
    <div class="mt-3">{{ $logs->links() }}</div>
@endsection
