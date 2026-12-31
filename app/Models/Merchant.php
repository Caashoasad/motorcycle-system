<?php

namespace App\Models;

use App\Enums\ApprovalStatus;
use App\Enums\District;
use App\Enums\ShopType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['user_id', 'shop_name', 'shop_type', 'description', 'address', 'district', 'latitude', 'longitude', 'status'])]
class Merchant extends Model
{
    protected function casts(): array
    {
        return [
            'shop_type' => ShopType::class,
            'status' => ApprovalStatus::class,
            'district' => District::class,
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /** The oldest orderable product with a photo, shown on the shop's card. */
    public function coverProduct(): HasOne
    {
        return $this->hasOne(Product::class)->ofMany(
            ['id' => 'min'],
            fn (Builder $product) => $product->orderable()->whereNotNull('image'),
        );
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', ApprovalStatus::Approved->value);
    }
}
