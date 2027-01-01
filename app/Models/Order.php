<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\District;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'order_number', 'customer_id', 'merchant_id', 'order_type',
    'pickup_address', 'pickup_district', 'pickup_latitude', 'pickup_longitude',
    'delivery_address', 'delivery_district', 'delivery_latitude', 'delivery_longitude',
    'pickup_contact_name', 'pickup_contact_phone', 'delivery_contact_name', 'delivery_contact_phone',
    'subtotal', 'delivery_fee', 'total_amount', 'notes', 'status',
    'platform_fee', 'merchant_commission', 'driver_earnings',
    'delivered_at', 'cancellation_reason', 'cancelled_by', 'cancelled_at',
])]
class Order extends Model
{
    protected function casts(): array
    {
        return [
            'order_type' => OrderType::class,
            'status' => OrderStatus::class,
            'pickup_district' => District::class,
            'delivery_district' => District::class,
            'pickup_latitude' => 'decimal:7',
            'pickup_longitude' => 'decimal:7',
            'delivery_latitude' => 'decimal:7',
            'delivery_longitude' => 'decimal:7',
            'subtotal' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'platform_fee' => 'decimal:2',
            'merchant_commission' => 'decimal:2',
            'driver_earnings' => 'decimal:2',
            'delivered_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    /** Seconds left for the customer to cancel; 0 once time is up or work on the order has started. */
    public function cancelSecondsLeft(): int
    {
        if ($this->status !== OrderStatus::Pending) {
            return 0;
        }

        $deadline = $this->created_at->copy()->addMinutes(config('mdms.orders.cancel_minutes'));

        return max(0, $deadline->getTimestamp() - now()->getTimestamp());
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function delivery(): HasOne
    {
        return $this->hasOne(Delivery::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('created_at');
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }
}
