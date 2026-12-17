<?php

namespace App\Models;

use App\Enums\District;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'address_name', 'full_address', 'district', 'latitude', 'longitude', 'is_default'])]
class Address extends Model
{
    /** The table has created_at only. */
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'is_default' => 'boolean',
            'district' => District::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
