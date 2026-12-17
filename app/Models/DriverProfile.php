<?php

namespace App\Models;

use App\Enums\ApprovalStatus;
use App\Enums\DriverAvailability;
use App\Enums\District;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'license_number', 'motorcycle_plate', 'motorcycle_model', 'district', 'availability', 'verification_status'])]
class DriverProfile extends Model
{
    protected function casts(): array
    {
        return [
            'availability' => DriverAvailability::class,
            'verification_status' => ApprovalStatus::class,
            'district' => District::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Approved drivers who are currently free to take a job (uses idx_driver_dispatch). */
    public function scopeDispatchable(Builder $query): Builder
    {
        return $query->where('verification_status', ApprovalStatus::Approved->value)
            ->where('availability', DriverAvailability::Available->value);
    }
}
