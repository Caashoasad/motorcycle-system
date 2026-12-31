<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Merchant;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * A merchant manages ONLY their own products. "Delete" archives (soft-deletes)
 * so past orders keep pointing at the product.
 */
class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $merchant = $this->merchant($request);
        $q = trim((string) $request->query('q', ''));
        $like = '%'.addcslashes($q, '%_\\').'%';

        $products = $merchant->products()
            ->with('category:id,category_name')
            ->when($q !== '', fn (Builder $b) => $b->where('product_name', 'like', $like))
            ->orderBy('product_name')
            ->paginate(20)
            ->withQueryString();

        return view('merchant.products.index', compact('merchant', 'products', 'q'));
    }

    public function create(Request $request): View
    {
        return view('merchant.products.form', [
            'merchant' => $this->merchant($request),
            'product' => new Product(['availability' => 'available', 'is_active' => true]),
            'categories' => Category::orderBy('category_name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $merchant = $this->merchant($request);
        $data = $this->validated($request);

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('products', 'public');
        }

        $product = $merchant->products()->create($data);

        return redirect()->route('merchant.products.index')->with('status', __('“:name” added.', ['name' => $product->product_name]));
    }

    public function edit(Request $request, Product $product): View
    {
        $this->authorizeProduct($request, $product);

        return view('merchant.products.form', [
            'merchant' => $this->merchant($request),
            'product' => $product,
            'categories' => Category::orderBy('category_name')->get(),
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $this->authorizeProduct($request, $product);
        $data = $this->validated($request);

        if ($request->hasFile('image')) {
            $old = $product->image;
            $data['image'] = $request->file('image')->store('products', 'public');
            if ($old) {
                Storage::disk('public')->delete($old);
            }
        }

        $product->update($data);

        return redirect()->route('merchant.products.index')->with('status', __('“:name” updated.', ['name' => $product->product_name]));
    }

    public function toggle(Request $request, Product $product): RedirectResponse
    {
        $this->authorizeProduct($request, $product);

        $product->update(['availability' => $product->availability === 'available' ? 'unavailable' : 'available']);

        return back()->with('status', $product->availability === 'available'
            ? __('“:name” is now available.', ['name' => $product->product_name])
            : __('“:name” is now unavailable.', ['name' => $product->product_name]));
    }

    public function destroy(Request $request, Product $product): RedirectResponse
    {
        $this->authorizeProduct($request, $product);
        $product->delete(); // soft delete (archive)

        return back()->with('status', __('“:name” archived. Past orders keep their record.', ['name' => $product->product_name]));
    }

    private function merchant(Request $request): Merchant
    {
        return $request->user()->merchant ?? abort(404, __('No business profile for this account.'));
    }

    private function authorizeProduct(Request $request, Product $product): void
    {
        abort_unless($product->merchant_id === $this->merchant($request)->id, 404);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'product_name' => ['required', 'string', 'max:150'],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')],
            'description' => ['nullable', 'string', 'max:2000'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'],
            'availability' => ['required', Rule::in(['available', 'unavailable'])],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        unset($data['image']);
        $data['is_active'] = true;

        return $data;
    }
}
