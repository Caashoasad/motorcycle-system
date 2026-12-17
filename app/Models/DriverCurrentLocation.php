<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Latest position per driver (primary key = driver_id), upserted on every GPS ping.
 * The table has updated_at only.
 */
#[Fillable(['driver_id', 'delivery_id', 'latitude', 'longitude', 'heading', 'speed_kmh'])]
class DriverCurrentLocation extends Model
{
    public const CREATED_AT = null;

    protected $primaryKey = 'driver_id';

    public $incrementing = false;

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'heading' => 'integer',
            'speed_kmh' => 'decimal:2',
        ];
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    public function delivery(): BelongsTo
    {
        return $this->belongsTo(Delivery::class);
    }
}
