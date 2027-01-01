<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Products are archived with SoftDeletes (deleted_at), never hard-deleted once
 * ordered, so order_items.product_id (ON DELETE RESTRICT) always resolves.
 */
#[Fillable(['merchant_id', 'category_id', 'product_name', 'description', 'price', 'image', 'availability', 'is_active'])]
class Product extends Model
{
    use SoftDeletes;

    /** Photos a merchant can add besides the main one. */
    public const MAX_EXTRA_PHOTOS = 5;

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_active' => 'boolean',
            'deleted_at' => 'datetime',
        ];
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** Extra photos, in the order they were added. */
    public function photos(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('id');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** Same rule as the orderable scope, for a product that is already loaded. */
    public function isOrderable(): bool
    {
        return $this->is_active && $this->availability === 'available' && ! $this->trashed();
    }

    /** Products a customer can put in the cart right now. */
    public function scopeOrderable(Builder $query): Builder
    {
        return $query->where('is_active', true)->where('availability', 'available');
    }
}
