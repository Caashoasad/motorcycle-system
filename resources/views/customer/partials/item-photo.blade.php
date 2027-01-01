{{-- Photo of an ordered product, or the service icon. Expects $item and $order. --}}
<span class="item-photo">
    @if ($item->product?->image)
        <img src="{{ asset('storage/'.$item->product->image) }}" alt="" loading="lazy">
    @else
        <i class="bi {{ $order->order_type->icon() }}" aria-hidden="true"></i>
    @endif
</span>
