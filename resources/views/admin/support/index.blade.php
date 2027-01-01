@extends('layouts.dashboard')

@section('title', __('Support inbox'))

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
        <div>
            <h1 class="page-title mb-1"><i class="bi bi-headset page-ico" aria-hidden="true"></i>{{ __('Support inbox') }}</h1>
            <p class="page-sub">{{ __('Messages from customers, drivers and merchants. They are notified when you reply.') }}</p>
        </div>
        <form method="GET" class="d-flex gap-2" role="search">
            @if (! empty($filters['status']))<input type="hidden" name="status" value="{{ $filters['status'] }}">@endif
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="{{ __('Subject, message, name…') }}" aria-label="{{ __('Search support messages') }}">
            <button class="btn btn-navy" type="submit" aria-label="{{ __('Search') }}"><i class="bi bi-search"></i></button>
        </form>
    </div>

    @php($keep = array_filter(['q' => $filters['q'] ?? null]))
    <ul class="nav nav-pills filter-tabs mb-3">
        <li class="nav-item"><a class="nav-link {{ empty($filters['status']) ? 'active' : '' }}" href="{{ route('admin.support.index', $keep) }}"><i class="bi bi-list-ul" aria-hidden="true"></i>{{ __('All') }} <span class="tab-count">{{ $counts->sum() }}</span></a></li>
        @foreach (\App\Enums\SupportStatus::cases() as $status)
            <li class="nav-item">
                <a class="nav-link {{ ($filters['status'] ?? null) === $status->value ? 'active' : '' }}" href="{{ route('admin.support.index', $keep + ['status' => $status->value]) }}">
                    <i class="bi {{ $status->icon() }}" aria-hidden="true"></i>{{ $status->label() }}
                    <span class="tab-count {{ $status === \App\Enums\SupportStatus::Open && ($counts[$status->value] ?? 0) ? 'attention' : '' }}">{{ $counts[$status->value] ?? 0 }}</span>
                </a>
            </li>
        @endforeach
    </ul>

    @forelse ($messages as $m)
        @php($bag = $errors->getBag("ticket{$m->id}"))
        <article class="d-card mb-3">
            <div class="d-card-body">
                <div class="row g-4">
                    <div class="col-lg-6">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                            <h2 class="d-card-title">{{ $m->subject }}</h2>
                            @include('partials.status-badge', ['status' => $m->status])
                        </div>
                        <div class="small text-body-secondary mb-3">
                            <i class="bi {{ $m->user->role->icon() }} me-1" aria-hidden="true"></i>{{ $m->user->full_name }} ({{ $m->user->role->label() }}), {{ $m->created_at->translatedFormat('j M Y, H:i') }}
                            @if ($m->user->phone)<br><i class="bi bi-telephone me-1" aria-hidden="true"></i><a href="tel:{{ $m->user->phone }}">{{ $m->user->phone }}</a>@endif
                            @if ($m->user->email) <i class="bi bi-envelope ms-2 me-1" aria-hidden="true"></i><a href="mailto:{{ $m->user->email }}">{{ $m->user->email }}</a>@endif
                        </div>
                        <p class="mb-0 text-break" style="white-space: pre-line">{{ $m->message }}</p>
                    </div>
                    <form method="POST" action="{{ route('admin.support.update', $m) }}" class="col-lg-6" novalidate>
                        @csrf @method('PATCH')
                        <label for="response-{{ $m->id }}" class="form-label fw-medium">{{ __('Reply') }}</label>
                        <textarea id="response-{{ $m->id }}" name="admin_response" rows="4" maxlength="3000"
                                  class="form-control {{ $bag->has('admin_response') ? 'is-invalid' : '' }}">{{ $bag->any() ? old('admin_response') : $m->admin_response }}</textarea>
                        @if ($bag->has('admin_response'))<div class="invalid-feedback">{{ $bag->first('admin_response') }}</div>@endif
                        <div class="d-flex gap-2 mt-2">
                            <select name="status" class="form-select" aria-label="{{ __('Status') }}, {{ $m->subject }}">
                                @php($selected = $bag->any() ? old('status') : ($m->status === \App\Enums\SupportStatus::Open ? 'resolved' : $m->status->value))
                                @foreach (\App\Enums\SupportStatus::options() as $v => $l)
                                    <option value="{{ $v }}" @selected($selected === $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                            <button class="btn btn-mdms text-nowrap" type="submit"><i class="bi bi-send me-1"></i> {{ __('Save reply') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </article>
    @empty
        <div class="d-card empty-state"><i class="bi bi-inbox"></i>{{ __('No support messages match this filter.') }}</div>
    @endforelse
    <div class="mt-3">{{ $messages->links() }}</div>
@endsection
