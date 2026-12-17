<?php

namespace App\Models;

use App\Enums\AssignmentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One row per assign/accept/reject/cancel event in driver_assignment_history. */
#[Fillable(['delivery_id', 'driver_id', 'assigned_by', 'assignment_status', 'assigned_at'])]
class DriverAssignment extends Model
{
    protected $table = 'driver_assignment_history';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'assignment_status' => AssignmentStatus::class,
            'assigned_at' => 'datetime',
        ];
    }

    public function delivery(): BelongsTo
    {
        return $this->belongsTo(Delivery::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }
}
