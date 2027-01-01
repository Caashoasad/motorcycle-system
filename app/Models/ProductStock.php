<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** How many are left of one size/color of a product; empty strings mean "no such choice". */
#[Fillable(['product_id', 'size', 'color', 'quantity'])]
class ProductStock extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return ['quantity' => 'integer'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function isFor(?string $size, ?string $color): bool
    {
        return $this->size === (string) $size && $this->color === (string) $color;
    }
}
