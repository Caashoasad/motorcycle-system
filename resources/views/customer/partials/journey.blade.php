{{-- How far an order has come. Expects $order. --}}
@php
    $flow = ['pending', 'confirmed', 'preparing', 'ready', 'assigned', 'picked_up', 'on_the_way', 'delivered'];
    $steps = $order->merchant_id
        ? ['pending' => __('Placed'), 'confirmed' => __('Confirmed'), 'preparing' => __('Preparing'), 'on_the_way' => __('On the way'), 'delivered' => __('Delivered')]
        : ['pending' => __('Requested'), 'assigned' => __('Driver assigned'), 'picked_up' => __('Picked up'), 'on_the_way' => __('On the way'), 'delivered' => __('Delivered')];
    $reached = array_search($order->status->value, $flow, true);
    $done = $reached === false ? [] : array_filter(array_keys($steps), fn ($step) => array_search($step, $flow, true) <= $reached);
@endphp
<ol class="journey" aria-label="{{ __('Order progress') }}">
    @foreach ($steps as $step => $label)
        <li class="{{ in_array($step, $done, true) ? 'done' : '' }} {{ $step === end($done) ? 'now' : '' }}"
            @if ($step === end($done)) aria-current="step" @endif>
            <span class="journey-ico"><i class="bi {{ $step === 'pending' ? 'bi-receipt' : \App\Enums\OrderStatus::from($step)->icon() }}" aria-hidden="true"></i></span>
            <span class="journey-label">{{ $label }}</span>
        </li>
    @endforeach
</ol>
