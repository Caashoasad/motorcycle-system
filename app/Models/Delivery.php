<?php

namespace App\Models;

use App\Enums\DeliveryStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'order_id', 'driver_id', 'assigned_at', 'accepted_at', 'picked_up_at', 'delivered_at',
    'distance_km', 'delivery_status', 'failure_reason',
])]
class Delivery extends Model
{
    protected function casts(): array
    {
        return [
            'delivery_status' => DeliveryStatus::class,
            'distance_km' => 'decimal:2',
            'assigned_at' => 'datetime',
            'accepted_at' => 'datetime',
            'picked_up_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(DriverAssignment::class)->orderBy('assigned_at');
    }

    public function route(): HasMany
    {
        return $this->hasMany(DriverLocation::class)->orderBy('recorded_at');
    }
}
