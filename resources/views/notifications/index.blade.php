@extends(auth()->user()->role === \App\Enums\UserRole::Customer ? 'layouts.customer' : 'layouts.dashboard')

@section('title', __('Notifications'))

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <h1 class="page-title mb-1"><i class="bi bi-bell page-ico" aria-hidden="true"></i>{{ __('Notifications') }}</h1>
            <p class="page-sub">{{ __('Updates about your orders, deliveries and account.') }}</p>
        </div>
        <form method="POST" action="{{ route('notifications.read-all') }}">
            @csrf @method('PATCH')
            <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-check2-all me-1"></i> {{ __('Mark all as read') }}</button>
        </form>
    </div>

    <div class="d-card">
        @forelse ($notifications as $n)
            @php($icon = match ($n->notification_type->value) { 'order' => 'bi-receipt', 'delivery' => 'bi-scooter', 'payment' => 'bi-credit-card', default => 'bi-info-circle' })
            <div class="list-row {{ $n->is_read ? '' : 'notif-unread' }}">
                <span class="list-ico"><i class="bi {{ $icon }}"></i></span>
                <div class="flex-grow-1 min-w-0">
                    <div class="fw-semibold">{{ \App\Support\StoredText::translate($n->title) }}
                        @unless ($n->is_read)<span class="st-badge warning ms-1">{{ __('New') }}</span>@endunless
                    </div>
                    <div class="small text-body-secondary">{{ \App\Support\StoredText::translate($n->message) }}</div>
                    <div class="small text-body-tertiary">{{ $n->created_at?->diffForHumans() }}</div>
                </div>
                @unless ($n->is_read)
                    <form method="POST" action="{{ route('notifications.read', $n) }}">
                        @csrf @method('PATCH')
                        <button class="btn btn-sm btn-link" type="submit"><i class="bi bi-check2 me-1" aria-hidden="true"></i> {{ __('Mark read') }}</button>
                    </form>
                @endunless
            </div>
        @empty
            <div class="empty-state"><i class="bi bi-bell-slash"></i>{{ __("You're all caught up. No notifications yet.") }}</div>
        @endforelse
    </div>
    <div class="mt-3">{{ $notifications->links() }}</div>
@endsection
