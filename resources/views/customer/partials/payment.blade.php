{{-- Payment method + notes. Expects $step; checkout may pass $mockPaymentEnabled. --}}
@php
    $mockPaymentEnabled = $mockPaymentEnabled ?? null;
    $methods = $mockPaymentEnabled === true
        ? [\App\Enums\PaymentMethod::Golis]
        : ($mockPaymentEnabled === false ? [] : \App\Enums\PaymentMethod::cases());
@endphp

<div class="d-card mb-3">
    <div class="d-card-body">
        <div class="form-section-title"><span class="step">{{ $step }}</span> Payment</div>
        @if ($mockPaymentEnabled === true)
            <p class="small text-warning-emphasis mb-3">Golis test mode: no real money is charged or transferred. The shop receives the order after you confirm the test payment.</p>
        @elseif ($mockPaymentEnabled === false)
            <div class="alert alert-warning small">Online payment is not connected yet. Orders cannot be submitted until a payment provider is configured.</div>
        @else
            <p class="small text-body-secondary mb-3">You pay the driver on delivery, in cash or by mobile money.</p>
        @endif

        @if ($methods !== [])
            <div class="row g-2" role="radiogroup" aria-label="Payment method">
                @foreach ($methods as $method)
                    <div class="col-sm-6 col-lg-4">
                        <input type="radio" class="btn-check" name="payment_method" id="pay-{{ $method->value }}" value="{{ $method->value }}"
                               @checked(old('payment_method', $mockPaymentEnabled === true ? 'golis' : 'cash') === $method->value)>
                        <label class="pay-option" for="pay-{{ $method->value }}">
                            <i class="bi {{ $method->value === 'cash' ? 'bi-cash' : ($method->value === 'other' ? 'bi-three-dots' : 'bi-phone') }} text-mdms-orange"></i>
                            {{ $method->label() }}
                        </label>
                    </div>
                @endforeach
            </div>
            @error('payment_method') <div class="text-danger small mt-2">{{ $message }}</div> @enderror
        @endif

        <label for="notes" class="form-label fw-medium mt-4">Notes for the driver <span class="text-body-secondary fw-normal">(optional)</span></label>
        <textarea id="notes" name="notes" rows="2" maxlength="1000" class="form-control @error('notes') is-invalid @enderror"
                  placeholder="Gate colour, floor, call before arriving…">{{ old('notes') }}</textarea>
        @error('notes') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>
