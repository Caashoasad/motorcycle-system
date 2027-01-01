{{-- Payment method + notes. Expects $step; checkout may pass $mockPaymentEnabled. --}}
@php
    $mockPaymentEnabled = $mockPaymentEnabled ?? null;
    $methods = $mockPaymentEnabled === true
        ? [\App\Enums\PaymentMethod::Golis]
        : ($mockPaymentEnabled === false ? [] : \App\Enums\PaymentMethod::cases());
@endphp

<div class="d-card mb-3">
    <div class="d-card-body">
        <div class="form-section-title"><span class="step">{{ $step }}</span> <i class="bi bi-credit-card" aria-hidden="true"></i>{{ __('Payment') }}</div>
        @if ($mockPaymentEnabled === true)
            <p class="small text-body-secondary mb-3">{{ __('Golis test mode: no real money is charged or transferred. The shop receives the order after you confirm the test payment.') }}</p>
        @elseif ($mockPaymentEnabled === false)
            <div class="alert alert-warning small">{{ __('Online payment is not connected yet. Orders cannot be submitted until a payment provider is configured.') }}</div>
        @else
            <p class="small text-body-secondary mb-3">{{ __('You pay the driver on delivery, in cash or by mobile money.') }}</p>
        @endif

        @if ($methods !== [])
            <div class="row g-2" role="radiogroup" aria-label="{{ __('Payment method') }}">
                @foreach ($methods as $method)
                    <div class="col-sm-6 col-lg-4">
                        <input type="radio" class="btn-check" name="payment_method" id="pay-{{ $method->value }}" value="{{ $method->value }}"
                               @checked(old('payment_method', $mockPaymentEnabled === true ? 'golis' : 'cash') === $method->value)>
                        <label class="pay-option" for="pay-{{ $method->value }}">
                            <i class="bi {{ $method->icon() }} text-mdms-orange"></i>
                            {{ $method->label() }}
                        </label>
                    </div>
                @endforeach
            </div>
            @error('payment_method') <div class="text-danger small mt-2">{{ $message }}</div> @enderror
        @endif

        <label for="notes" class="form-label mt-4"><i class="bi bi-chat-left-text" aria-hidden="true"></i>{{ __('Notes for the driver') }} <span class="text-body-secondary fw-normal">({{ __('optional') }})</span></label>
        <textarea id="notes" name="notes" rows="2" maxlength="1000" class="form-control @error('notes') is-invalid @enderror"
                  placeholder="{{ __('Gate colour, floor, call before arriving…') }}">{{ old('notes') }}</textarea>
        @error('notes') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>
