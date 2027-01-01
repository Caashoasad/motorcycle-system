@extends('layouts.dashboard')

@section('title', __('Activity log'))

@php($icons = [
    'auth' => 'bi-box-arrow-in-right', 'category' => 'bi-tags', 'delivery_fee' => 'bi-calculator', 'dispatch' => 'bi-kanban',
    'driver' => 'bi-person-badge', 'merchant' => 'bi-shop', 'payment' => 'bi-credit-card', 'report' => 'bi-download',
    'support' => 'bi-headset', 'user' => 'bi-person-gear',
])

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <h1 class="page-title mb-1"><i class="bi bi-journal-text page-ico" aria-hidden="true"></i>{{ __('Activity log') }}</h1>
            <p class="page-sub">{{ __('Every admin sign-in and action, newest first.') }}</p>
        </div>
        <form method="GET" class="d-flex gap-2" role="search">
            <input type="search" name="q" value="{{ $q }}" class="form-control" placeholder="{{ __('Action or description…') }}" aria-label="{{ __('Search activity') }}">
            <button class="btn btn-navy" type="submit"><i class="bi bi-search"></i></button>
        </form>
    </div>

    <div class="d-card">
        @if ($logs->isEmpty())
            <div class="empty-state"><i class="bi bi-journal-text"></i>{{ $q !== '' ? __('No activity matches this search.') : __('No activity recorded.') }}</div>
        @else
            <div class="table-responsive">
                <table class="table d-table">
                    <thead><tr><th>{{ __('When') }}</th><th>{{ __('Admin') }}</th><th>{{ __('Action') }}</th><th>{{ __('Details') }}</th><th>{{ __('IP') }}</th></tr></thead>
                    <tbody>
                    @foreach ($logs as $log)
                        <tr>
                            <td class="small text-nowrap">{{ $log->created_at->translatedFormat('j M Y, H:i') }}</td>
                            <td>{{ $log->admin?->full_name ?? '—' }}</td>
                            <td class="text-nowrap"><i class="bi {{ $icons[\Illuminate\Support\Str::before($log->action, '.')] ?? 'bi-dot' }} text-mdms-orange me-2" aria-hidden="true"></i>{{ __(\Illuminate\Support\Str::ucfirst(str_replace(['.', '_'], ' ', $log->action))) }}</td>
                            <td class="small">{{ \App\Support\StoredText::translate($log->description) }}</td>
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
