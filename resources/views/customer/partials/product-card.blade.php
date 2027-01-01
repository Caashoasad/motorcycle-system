{{-- One product with its "Add" button. Expects $product; pass $showShop to name the shop. --}}
<div class="dish">
    <span class="dish-photo">
        @if ($product->image)
            <img src="{{ asset('storage/'.$product->image) }}" alt="" loading="lazy">
        @else
            <i class="bi {{ $product->merchant->shop_type->icon() }}" aria-hidden="true"></i>
        @endif
    </span>
    <a href="{{ route('customer.products.show', $product) }}" class="dish-name stretched-link">{{ $product->product_name }}</a>
    @if ($showShop ?? false)
        <span class="dish-meta"><i class="bi bi-shop me-1" aria-hidden="true"></i><a href="{{ route('customer.merchants.show', $product->merchant) }}">{{ $product->merchant->shop_name }}</a></span>
    @elseif ($product->description)
        <span class="dish-meta">{{ \Illuminate\Support\Str::limit($product->description, 80) }}</span>
    @endif
    <div class="dish-foot">
        <span class="dish-price">{{ config('mdms.currency.symbol') }}{{ number_format((float) $product->price, 2) }}</span>
        @if ($product->isSoldOut())
            <span class="sold-out">{{ __('Sold out') }}</span>
        @elseif ($product->hasOptions())
            <a href="{{ route('customer.products.show', $product) }}" class="btn btn-sm btn-mdms" aria-label="{{ __('Choose a size or color of :product', ['product' => $product->product_name]) }}">{{ __('Choose') }}</a>
        @else
        <form method="POST" action="{{ route('customer.cart.add', $product) }}">
            @csrf
            <button class="btn btn-sm btn-mdms" type="submit" aria-label="{{ __('Add :product to cart', ['product' => $product->product_name]) }}"><i class="bi bi-plus-lg" aria-hidden="true"></i> {{ __('Add') }}</button>
        </form>
        @endif
    </div>
</div>
