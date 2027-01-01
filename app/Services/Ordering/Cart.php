<?php

namespace App\Services\Ordering;

use App\Models\Merchant;
use App\Models\Product;
use App\Support\ProductOptions;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Collection;

/**
 * Session cart holding products from ONE merchant (one order = one pickup point).
 *
 * Each size/color of a product is its own line. Its key is the product id, plus a
 * hash of the choice when there is one, so (int) $key is always the product id.
 *
 * Only product ids, choices and quantities are stored. Names and prices are always re-read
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

    /** @return array<int|string, int> line key => quantity */
    public function quantities(): array
    {
        return $this->session->get(self::KEY.'.items', []);
    }

    /** How many of a product are in the cart, in every size and color. */
    public function quantityOf(Product $product): int
    {
        return collect($this->quantities())->filter(fn (int $qty, int|string $key) => (int) $key === $product->id)->sum();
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
    public function add(Product $product, int $qty = 1, ?string $size = null, ?string $color = null): bool
    {
        $replaced = false;

        if ($this->merchantId() !== null && $this->merchantId() !== $product->merchant_id) {
            $this->clear();
            $replaced = true;
        }

        $items = $this->quantities();
        $key = $size === null && $color === null
            ? $product->id
            : $product->id.'-'.substr(hash('sha256', json_encode([$size, $color])), 0, 12);
        $items[$key] = min(self::MAX_QTY, ($items[$key] ?? 0) + max(1, $qty));

        $this->session->put(self::KEY, [
            'merchant_id' => $product->merchant_id,
            'items' => $items,
            'choices' => [$key => ['size' => $size, 'color' => $color]] + $this->choices(),
        ]);

        return $replaced;
    }

    /** @return array<int|string, array{size: ?string, color: ?string}> */
    private function choices(): array
    {
        return $this->session->get(self::KEY.'.choices', []);
    }

    public function update(int|string $key, int $qty): void
    {
        $items = $this->quantities();

        if ($qty <= 0) {
            unset($items[$key]);
        } elseif (isset($items[$key])) {
            $items[$key] = min(self::MAX_QTY, $qty);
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
     * made unavailable since being added, and sizes or colors no longer offered, are
     * dropped from the session cart.
     *
     * @return Collection<int, array{key: int|string, product: Product, size: ?string, color: ?string, options: ?string, quantity: int, line_total: float}>
     */
    public function lines(): Collection
    {
        $quantities = $this->quantities();
        if ($quantities === []) {
            return collect();
        }

        $products = Product::orderable()
            ->where('merchant_id', $this->merchantId())
            ->whereIn('id', array_map('intval', array_keys($quantities)))
            ->get()
            ->keyBy('id');

        $choices = $this->choices();
        $lines = collect();
        foreach ($quantities as $key => $quantity) {
            $product = $products->get((int) $key);
            $size = $choices[$key]['size'] ?? null;
            $color = $choices[$key]['color'] ?? null;

            if (! $product?->offers($size, $color)) {
                $this->update($key, 0);

                continue;
            }

            $lines->push([
                'key' => $key,
                'product' => $product,
                'size' => $size,
                'color' => $color,
                'options' => ProductOptions::label($size, $color),
                'quantity' => $quantity,
                'line_total' => round((float) $product->price * $quantity, 2),
            ]);
        }

        return $lines;
    }

    public function subtotal(): float
    {
        return round($this->lines()->sum('line_total'), 2);
    }
}
