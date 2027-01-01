{{-- Cart lines in a summary card. Expects $lines. --}}
@foreach ($lines as $line)
    <div class="list-row">
        <span class="fw-semibold">{{ $line['quantity'] }}×</span>
        <span class="flex-grow-1 min-w-0">{{ $line['product']->product_name }}@if ($line['options'])<span class="d-block small text-body-secondary">{{ $line['options'] }}</span>@endif</span>
        <span class="price small">{{ config('mdms.currency.symbol') }}{{ number_format($line['line_total'], 2) }}</span>
    </div>
@endforeach
