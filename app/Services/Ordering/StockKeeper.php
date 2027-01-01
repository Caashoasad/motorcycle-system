<?php

namespace App\Services\Ordering;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductStock;
use App\Support\ProductOptions;
use Illuminate\Database\Eloquent\Collection as StockRows;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Changes how many of a product are left. Rows are locked before they are read, so two
 * customers can never buy the same last item. Call take() and giveBack() in a transaction.
 */
class StockKeeper
{
    /**
     * Takes the cart lines out of stock.
     *
     * @param  Collection<int, array{key: int|string, product: Product, size: ?string, color: ?string, quantity: int}>  $lines
     * @return list<int|string> keys of the lines whose stock is counted
     *
     * @throws ValidationException when something sold out in the meantime
     */
    public function take(Collection $lines): array
    {
        $stocks = $this->lock($lines->pluck('product.id')->unique()->all())->groupBy('product_id');
        $taken = [];

        foreach ($lines as $line) {
            $rows = $stocks->get($line['product']->id);
            if (! $rows) {
                continue;
            }

            $row = $rows->first(fn (ProductStock $stock) => $stock->isFor($line['size'], $line['color']));
            if (! $row || $row->quantity < $line['quantity']) {
                throw ValidationException::withMessages([
                    'workflow' => __(':product has just sold out or has fewer left than you chose. Check your cart.', ['product' => $line['product']->product_name]),
                ]);
            }

            $row->decrement('quantity', $line['quantity']);
            $taken[] = $line['key'];
        }

        return $taken;
    }

    /** Puts the items of a cancelled order back. Sizes and colors no longer counted are skipped. */
    public function giveBack(Order $order): void
    {
        $order->items()->where('stock_taken', true)->orderBy('product_id')->get()
            ->each(function (OrderItem $item): void {
                ProductStock::where('product_id', $item->product_id)
                    ->where('size', (string) $item->size)->where('color', (string) $item->color)
                    ->increment('quantity', $item->quantity);
                $item->update(['stock_taken' => false]);
            });
    }

    /**
     * Saves the numbers a merchant typed. The change is applied to the current number, so
     * items sold while the form was open stay counted.
     *
     * @param  list<array{size?: ?string, color?: ?string, quantity?: int|string|null, was?: int|string|null}>  $typed
     */
    public function save(Product $product, bool $counted, array $typed): void
    {
        DB::transaction(function () use ($product, $counted, $typed): void {
            $current = $this->lock([$product->id]);
            $typed = collect($typed)->map(fn (array $row) => [
                'size' => ProductOptions::parse($row['size'] ?? null)[0] ?? '',
                'color' => ProductOptions::parseColors($row['color'] ?? null)[0] ?? '',
                'quantity' => (int) ($row['quantity'] ?? 0),
                'was' => (int) ($row['was'] ?? 0),
            ]);

            $keep = [];
            foreach ($counted ? $product->choices() : [] as [$size, $color]) {
                $row = $current->first(fn (ProductStock $stock) => $stock->isFor($size, $color))
                    ?? new ProductStock(['product_id' => $product->id, 'size' => $size, 'color' => $color, 'quantity' => 0]);
                $input = $typed->first(fn (array $input) => $input['size'] === $size && $input['color'] === $color);

                if ($input) {
                    $row->quantity = $row->exists ? max(0, $row->quantity + $input['quantity'] - $input['was']) : $input['quantity'];
                }
                $row->save();
                $keep[] = $row->id;
            }

            $product->stocks()->whereKeyNot($keep)->delete();
        });
    }

    /**
     * @param  list<int>  $productIds
     * @return StockRows<int, ProductStock>
     */
    private function lock(array $productIds): StockRows
    {
        return ProductStock::whereIn('product_id', $productIds)->orderBy('id')->lockForUpdate()->get();
    }
}
