<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabels;

/** Used by merchants.status and driver_profiles.verification_status. */
enum ApprovalStatus: string
{
    use HasLabels;

    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function badge(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Approved => 'success',
            self::Rejected => 'danger',
        };
    }
}
