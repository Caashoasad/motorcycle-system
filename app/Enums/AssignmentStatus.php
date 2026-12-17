<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabels;

enum AssignmentStatus: string
{
    use HasLabels;

    case Assigned = 'assigned';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';
}
