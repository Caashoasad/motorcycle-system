<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Merchant;
use App\Models\Product;
use App\Services\Ordering\StockKeeper;
use App\Support\ProductOptions;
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
            ->with(['category:id,category_name', 'stocks'])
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
            'photos' => collect(),
            'categories' => Category::orderBy('category_name')->get(),
        ]);
    }

    public function store(Request $request, StockKeeper $stock): RedirectResponse
    {
        $merchant = $this->merchant($request);
        $data = $this->validated($request);

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('products', 'public');
        }

        $product = $merchant->products()->create($data);
        $this->addPhotos($request, $product);
        $stock->save($product, $request->boolean('track_stock'), $request->input('stock', []));

        return redirect()->route('merchant.products.index')->with('status', __('“:name” added.', ['name' => $product->product_name]));
    }

    public function edit(Request $request, Product $product): View
    {
        $this->authorizeProduct($request, $product);

        return view('merchant.products.form', [
            'merchant' => $this->merchant($request),
            'product' => $product,
            'photos' => $product->photos,
            'categories' => Category::orderBy('category_name')->get(),
        ]);
    }

    public function update(Request $request, Product $product, StockKeeper $stock): RedirectResponse
    {
        $this->authorizeProduct($request, $product);
        $data = $this->validated($request, $product);

        if ($request->hasFile('image')) {
            $old = $product->image;
            $data['image'] = $request->file('image')->store('products', 'public');
            if ($old) {
                Storage::disk('public')->delete($old);
            }
        }

        $product->update($data);
        $this->removePhotos($request, $product);
        $this->addPhotos($request, $product);
        $stock->save($product, $request->boolean('track_stock'), $request->input('stock', []));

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

    private function addPhotos(Request $request, Product $product): void
    {
        foreach ($request->file('photos', []) as $photo) {
            $product->photos()->create(['path' => $photo->store('products', 'public')]);
        }
    }

    private function removePhotos(Request $request, Product $product): void
    {
        $removed = $product->photos()->whereKey($request->input('remove_photos', []))->get();

        $product->photos()->whereKey($removed->modelKeys())->delete();
        Storage::disk('public')->delete($removed->pluck('path')->all());
    }

    private function validated(Request $request, ?Product $product = null): array
    {
        $kept = $product?->photos()->whereKeyNot(array_filter((array) $request->input('remove_photos'), 'is_numeric'))->count() ?? 0;

        $data = $request->validate([
            'product_name' => ['required', 'string', 'max:150'],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')],
            'description' => ['nullable', 'string', 'max:2000'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'],
            'availability' => ['required', Rule::in(['available', 'unavailable'])],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'sizes' => ['nullable', 'string', 'max:600', ProductOptions::rule()],
            'colors' => ['nullable', 'string', 'max:600', ProductOptions::rule()],
            'track_stock' => ['nullable', 'boolean'],
            'stock' => ['array', 'max:'.ProductOptions::MAX_VALUES ** 2],
            'stock.*' => ['array'],
            'stock.*.size' => ['nullable', 'string', 'max:'.ProductOptions::MAX_LENGTH],
            'stock.*.color' => ['nullable', 'string', 'max:'.ProductOptions::MAX_LENGTH],
            'stock.*.quantity' => ['nullable', 'integer', 'min:0', 'max:99999'],
            'stock.*.was' => ['nullable', 'integer'],
            'photos' => ['nullable', 'array', 'max:'.max(0, Product::MAX_EXTRA_PHOTOS - $kept)],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_photos' => ['nullable', 'array'],
            'remove_photos.*' => ['integer'],
        ], [
            'photos.max' => __('A product can have up to :count extra photos.', ['count' => Product::MAX_EXTRA_PHOTOS]),
        ]);

        unset($data['image'], $data['photos'], $data['remove_photos'], $data['track_stock'], $data['stock']);
        $data['is_active'] = true;
        $data['sizes'] = ProductOptions::parse($data['sizes'] ?? null);
        $data['colors'] = ProductOptions::parseColors($data['colors'] ?? null);

        return $data;
    }
}
