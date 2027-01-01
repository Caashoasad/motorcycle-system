@extends(auth()->user()->role === \App\Enums\UserRole::Customer ? 'layouts.customer' : 'layouts.dashboard')

@section('title', __('Help'))

@section('content')
    <h1 class="page-title mb-1"><i class="bi bi-headset page-ico" aria-hidden="true"></i>{{ __('Help and support') }}</h1>
    <p class="page-sub mb-4">{{ __('Problem with an order or your account? Send us a message; replies appear below.') }}</p>

    <div class="row g-4">
        <div class="col-lg-5 order-lg-2">
            <form method="POST" action="{{ route('support.store') }}" class="d-card sticky-summary" novalidate>
                @csrf
                <div class="d-card-body">
                    <h2 class="d-card-title mb-3"><i class="bi bi-envelope text-mdms-orange me-1"></i> {{ __('New message') }}</h2>
                    <div class="mb-3">
                        <label for="subject" class="form-label fw-medium"><i class="bi bi-tag" aria-hidden="true"></i>{{ __('Subject') }}</label>
                        <input id="subject" name="subject" maxlength="200" required value="{{ old('subject') }}"
                               placeholder="{{ __('e.g. My order is late') }}" class="form-control @error('subject') is-invalid @enderror">
                        @error('subject') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    @if ($orders->isNotEmpty())
                        <div class="mb-3">
                            <label for="order_number" class="form-label fw-medium"><i class="bi bi-receipt" aria-hidden="true"></i>{{ __('About an order') }} <span class="text-body-secondary fw-normal">({{ __('optional') }})</span></label>
                            <select id="order_number" name="order_number" class="form-select">
                                <option value="">{{ __('Not about a specific order') }}</option>
                                @foreach ($orders as $no)
                                    <option value="{{ $no }}" @selected(old('order_number', request('order')) === $no)>{{ $no }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <div class="mb-3">
                        <label for="message" class="form-label fw-medium"><i class="bi bi-chat-left-text" aria-hidden="true"></i>{{ __('Message') }}</label>
                        <textarea id="message" name="message" rows="5" maxlength="3000" required
                                  class="form-control @error('message') is-invalid @enderror">{{ old('message') }}</textarea>
                        @error('message') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <button class="btn btn-mdms w-100" type="submit"><i class="bi bi-send me-1" aria-hidden="true"></i> {{ __('Send message') }}</button>
                </div>
            </form>
        </div>

        <div class="col-lg-7 order-lg-1">
            @forelse ($messages as $m)
                <div class="d-card mb-3">
                    <div class="d-card-body">
                        <div class="d-flex justify-content-between gap-2 mb-1">
                            <span class="fw-semibold">{{ $m->subject }}</span>
                            @include('partials.status-badge', ['status' => $m->status])
                        </div>
                        <div class="small text-body-tertiary mb-2">{{ $m->created_at->translatedFormat('j M Y, H:i') }}</div>
                        <p class="mb-0" style="white-space: pre-line">{{ $m->message }}</p>
                        @if ($m->admin_response)
                            <div class="info-strip mt-3 align-items-start">
                                <i class="bi bi-headset mt-1"></i>
                                <div><strong>{{ __('Support team:') }}</strong> <span style="white-space: pre-line">{{ $m->admin_response }}</span></div>
                            </div>
                        @endif
                    </div>
                </div>
            @empty
                <div class="d-card empty-state"><i class="bi bi-chat-square-text"></i>{{ __('No messages yet.') }}</div>
            @endforelse
            {{ $messages->links() }}
        </div>
    </div>
@endsection
