@extends(auth()->user()->role === \App\Enums\UserRole::Customer ? 'layouts.customer' : 'layouts.dashboard')

@section('title', 'Support')

@section('content')
    <h1 class="page-title mb-1">Help &amp; support</h1>
    <p class="page-sub mb-4">Problem with an order or your account? Send us a message; replies appear below.</p>

    <div class="row g-4">
        <div class="col-lg-5 order-lg-2">
            <form method="POST" action="{{ route('support.store') }}" class="d-card sticky-summary" novalidate>
                @csrf
                <div class="d-card-body">
                    <h2 class="d-card-title mb-3"><i class="bi bi-envelope text-mdms-orange me-1"></i> New message</h2>
                    <div class="mb-3">
                        <label for="subject" class="form-label fw-medium">Subject</label>
                        <input id="subject" name="subject" maxlength="200" required value="{{ old('subject') }}"
                               placeholder="e.g. My order is late" class="form-control @error('subject') is-invalid @enderror">
                        @error('subject') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    @if ($orders->isNotEmpty())
                        <div class="mb-3">
                            <label for="order_number" class="form-label fw-medium">About an order <span class="text-body-secondary fw-normal">(optional)</span></label>
                            <select id="order_number" name="order_number" class="form-select">
                                <option value="">Not about a specific order</option>
                                @foreach ($orders as $no)
                                    <option value="{{ $no }}" @selected(old('order_number', request('order')) === $no)>{{ $no }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <div class="mb-3">
                        <label for="message" class="form-label fw-medium">Message</label>
                        <textarea id="message" name="message" rows="5" maxlength="3000" required
                                  class="form-control @error('message') is-invalid @enderror">{{ old('message') }}</textarea>
                        @error('message') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <button class="btn btn-mdms w-100" type="submit"><i class="bi bi-send me-1"></i> Send message</button>
                </div>
            </form>
        </div>

        <div class="col-lg-7 order-lg-1">
            @forelse ($messages as $m)
                @php($badge = match ($m->status->value) { 'open' => 'warning', 'in_progress' => 'info', 'resolved' => 'success', default => 'secondary' })
                <div class="d-card mb-3">
                    <div class="d-card-body">
                        <div class="d-flex justify-content-between gap-2 mb-1">
                            <span class="fw-semibold">{{ $m->subject }}</span>
                            <span class="st-badge {{ $badge }}">{{ $m->status->label() }}</span>
                        </div>
                        <div class="small text-body-tertiary mb-2">{{ $m->created_at->format('j M Y, H:i') }}</div>
                        <p class="mb-0" style="white-space: pre-line">{{ $m->message }}</p>
                        @if ($m->admin_response)
                            <div class="info-strip mt-3 align-items-start">
                                <i class="bi bi-headset mt-1"></i>
                                <div><strong>Support team:</strong> <span style="white-space: pre-line">{{ $m->admin_response }}</span></div>
                            </div>
                        @endif
                    </div>
                </div>
            @empty
                <div class="d-card empty-state"><i class="bi bi-chat-square-text"></i>No messages yet.</div>
            @endforelse
            {{ $messages->links() }}
        </div>
    </div>
@endsection
