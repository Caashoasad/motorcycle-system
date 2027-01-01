<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\Ordering\Cart;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CartController extends Controller
{
    public function add(Request $request, Product $product, Cart $cart): RedirectResponse
    {
        $orderable = Product::orderable()->whereKey($product->id)
            ->whereHas('merchant', fn ($m) => $m->approved())->exists();
        abort_unless($orderable, 404);

        $data = $request->validate([
            'quantity' => ['nullable', 'integer', 'min:1', 'max:'.Cart::MAX_QTY],
            'size' => $product->sizes ? ['required', 'string', Rule::in($product->sizes)] : ['exclude'],
            'color' => $product->colors ? ['required', 'string', Rule::in($product->colors)] : ['exclude'],
        ], [
            'size' => __('Choose a size.'),
            'color' => __('Choose a color.'),
        ]);

        $replaced = $cart->add($product, (int) ($data['quantity'] ?? 1), $data['size'] ?? null, $data['color'] ?? null);

        $response = $request->boolean('buy_now') ? redirect()->route('customer.checkout') : back();

        return $response->with('status', $replaced
            ? __('Your cart had items from another shop, so it was cleared. :product added.', ['product' => $product->product_name])
            : __(':product added to your cart.', ['product' => $product->product_name]));
    }

    public function update(Request $request, string $line, Cart $cart): RedirectResponse
    {
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:0', 'max:'.Cart::MAX_QTY]]);

        $cart->update($line, (int) $data['quantity']);

        return back();
    }

    public function clear(Cart $cart): RedirectResponse
    {
        $cart->clear();

        return redirect()->route('customer.services')->with('status', __('Your cart is now empty.'));
    }
}
