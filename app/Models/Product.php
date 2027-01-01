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
#[Fillable(['merchant_id', 'category_id', 'product_name', 'description', 'price', 'image', 'availability', 'is_active', 'sizes', 'colors'])]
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
            'sizes' => 'array',
            'colors' => 'array',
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

    /** What is left of each size/color; empty when the shop does not count this product. */
    public function stocks(): HasMany
    {
        return $this->hasMany(ProductStock::class);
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

    /** The customer has to choose a size or color before buying. */
    public function hasOptions(): bool
    {
        return (bool) ($this->sizes || $this->colors);
    }

    /** True when this exact choice can be bought: one of the sizes/colors offered, or none if none are. */
    public function offers(?string $size, ?string $color): bool
    {
        return ($this->sizes ? in_array($size, $this->sizes, true) : $size === null)
            && ($this->colors ? in_array($color, $this->colors, true) : $color === null);
    }

    /**
     * Every size/color combination sold, with '' where there is no such choice.
     *
     * @return list<array{string, string}>
     */
    public function choices(): array
    {
        return collect($this->sizes ?: [''])->crossJoin($this->colors ?: [''])->all();
    }

    /** How many are left of this choice, or null when the shop does not count this product. */
    public function stockFor(?string $size, ?string $color): ?int
    {
        if ($this->stocks->isEmpty()) {
            return null;
        }

        return $this->stocks->first(fn (ProductStock $stock) => $stock->isFor($size, $color))?->quantity ?? 0;
    }

    public function isSoldOut(): bool
    {
        return $this->stocks->isNotEmpty() && $this->stocks->sum('quantity') === 0;
    }

    /** Leaves out products that are counted and have nothing left. */
    public function scopeInStock(Builder $query): Builder
    {
        return $query->where(fn (Builder $b) => $b->whereDoesntHave('stocks')
            ->orWhereHas('stocks', fn (Builder $stock) => $stock->where('quantity', '>', 0)));
    }

    /** Products a customer can put in the cart right now. */
    public function scopeOrderable(Builder $query): Builder
    {
        return $query->where('is_active', true)->where('availability', 'available');
    }
}
