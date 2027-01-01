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

    /** How many of exactly this choice are in the cart. */
    public function quantityOfChoice(Product $product, ?string $size, ?string $color): int
    {
        return $this->quantities()[$this->key($product, $size, $color)] ?? 0;
    }

    private function key(Product $product, ?string $size, ?string $color): int|string
    {
        return $size === null && $color === null
            ? $product->id
            : $product->id.'-'.substr(hash('sha256', json_encode([$size, $color])), 0, 12);
    }

    /** The most of this choice one order can have. */
    private function limit(Product $product, ?string $size, ?string $color): int
    {
        return min(self::MAX_QTY, $product->stockFor($size, $color) ?? self::MAX_QTY);
    }

    /** Adds a product, up to what is in stock. Returns true when this replaced a cart from another merchant. */
    public function add(Product $product, int $qty = 1, ?string $size = null, ?string $color = null): bool
    {
        $replaced = false;

        if ($this->merchantId() !== null && $this->merchantId() !== $product->merchant_id) {
            $this->clear();
            $replaced = true;
        }

        $items = $this->quantities();
        $key = $this->key($product, $size, $color);
        $items[$key] = min($this->limit($product, $size, $color), ($items[$key] ?? 0) + max(1, $qty));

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
     * made unavailable since being added, and sizes or colors no longer offered or sold
     * out, are dropped from the session cart. Quantities are lowered to what is left.
     *
     * @return Collection<int, array{key: int|string, product: Product, size: ?string, color: ?string, options: ?string, quantity: int, max: int, line_total: float}>
     */
    public function lines(): Collection
    {
        $quantities = $this->quantities();
        if ($quantities === []) {
            return collect();
        }

        $products = Product::orderable()
            ->with('stocks')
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

            $max = $product?->offers($size, $color) ? $this->limit($product, $size, $color) : 0;

            if ($quantity > $max) {
                $quantity = $max;
                $this->update($key, $quantity);
            }
            if ($quantity === 0) {
                continue;
            }

            $lines->push([
                'key' => $key,
                'product' => $product,
                'size' => $size,
                'color' => $color,
                'options' => ProductOptions::label($size, $color),
                'quantity' => $quantity,
                'max' => $max,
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
