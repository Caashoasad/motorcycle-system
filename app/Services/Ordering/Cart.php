<?php

namespace App\Services\Ordering;

use App\Models\Merchant;
use App\Models\Product;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Collection;

/**
 * Session cart holding products from ONE merchant (one order = one pickup point).
 *
 * Only product ids and quantities are stored. Names and prices are always re-read
 * from the database, so a customer can never submit their own prices.
 */
class Cart
{
    private const KEY = 'cart';

    public const MAX_QTY = 50;

    public function __construct(private readonly Session $session) {}

    public function merchantId(): ?int
    {
        return $this->session->get(self::KEY.'.merchant_id');
    }

    /** @return array<int, int> product_id => quantity */
    public function quantities(): array
    {
        return $this->session->get(self::KEY.'.items', []);
    }

    public function count(): int
    {
        return array_sum($this->quantities());
    }

    public function isEmpty(): bool
    {
        return $this->quantities() === [];
    }

    /** Adds a product. Returns true when this replaced a cart from another merchant. */
    public function add(Product $product, int $qty = 1): bool
    {
        $replaced = false;

        if ($this->merchantId() !== null && $this->merchantId() !== $product->merchant_id) {
            $this->clear();
            $replaced = true;
        }

        $items = $this->quantities();
        $items[$product->id] = min(self::MAX_QTY, ($items[$product->id] ?? 0) + max(1, $qty));

        $this->session->put(self::KEY, ['merchant_id' => $product->merchant_id, 'items' => $items]);

        return $replaced;
    }

    public function update(int $productId, int $qty): void
    {
        $items = $this->quantities();

        if ($qty <= 0) {
            unset($items[$productId]);
        } elseif (isset($items[$productId])) {
            $items[$productId] = min(self::MAX_QTY, $qty);
        }

        $items === [] ? $this->clear() : $this->session->put(self::KEY.'.items', $items);
    }

    public function clear(): void
    {
        $this->session->forget(self::KEY);
    }

    public function merchant(): ?Merchant
    {
        return $this->merchantId() ? Merchant::approved()->find($this->merchantId()) : null;
    }

    /**
     * Cart lines priced from the database. Products that were removed, archived or
     * made unavailable since being added are dropped from the session cart.
     *
     * @return Collection<int, array{product: Product, quantity: int, line_total: float}>
     */
    public function lines(): Collection
    {
        $quantities = $this->quantities();
        if ($quantities === []) {
            return collect();
        }

        $products = Product::orderable()
            ->where('merchant_id', $this->merchantId())
            ->whereIn('id', array_keys($quantities))
            ->get()
            ->keyBy('id');

        $stale = array_diff(array_keys($quantities), $products->keys()->all());
        foreach ($stale as $id) {
            $this->update($id, 0);
        }

        return $products->map(fn (Product $p) => [
            'product' => $p,
            'quantity' => $quantities[$p->id],
            'line_total' => round((float) $p->price * $quantities[$p->id], 2),
        ])->values();
    }

    public function subtotal(): float
    {
        return round($this->lines()->sum('line_total'), 2);
    }
}
