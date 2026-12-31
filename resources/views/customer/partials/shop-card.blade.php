{{-- One restaurant or shop. Expects $merchant with coverProduct and products_count. --}}
<a href="{{ route('customer.merchants.show', $merchant) }}" class="shop">
    <span class="shop-photo shop-type-{{ $merchant->shop_type->value }}">
        @if ($merchant->coverProduct)
            <img src="{{ asset('storage/'.$merchant->coverProduct->image) }}" alt="" loading="lazy">
        @else
            <i class="bi {{ $merchant->shop_type->value === 'restaurant' ? 'bi-egg-fried' : 'bi-basket2' }}" aria-hidden="true"></i>
        @endif
    </span>
    <h3 class="text-truncate">{{ $merchant->shop_name }}</h3>
    <p class="text-truncate">{{ $merchant->shop_type->label() }}, {{ trans_choice(':count item|:count items', $merchant->products_count) }}</p>
    <p class="text-truncate">{{ $merchant->address }}</p>
</a>
