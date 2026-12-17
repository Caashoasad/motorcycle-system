<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['category_name', 'description'])]
class Category extends Model
{
    /** The table has created_at only. */
    public const UPDATED_AT = null;

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
