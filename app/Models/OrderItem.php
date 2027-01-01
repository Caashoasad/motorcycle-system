<?php

namespace App\Models;

use App\Support\ProductOptions;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Snapshot of a product at order time; the table has no timestamps. */
#[Fillable(['order_id', 'product_id', 'product_name', 'quantity', 'unit_price', 'subtotal', 'size', 'color', 'stock_taken'])]
class OrderItem extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'stock_taken' => 'boolean',
            'unit_price' => 'decimal:2',
            'subtotal' => 'decimal:2',
        ];
    }

    /** The size and color bought, ready to show. */
    public function optionsLabel(): ?string
    {
        return ProductOptions::label($this->size, $this->color);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** Includes archived products so old orders still show what was bought. */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }
}
