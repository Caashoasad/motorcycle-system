<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabels;

enum SupportStatus: string
{
    use HasLabels;

    case Open = 'open';
    case InProgress = 'in_progress';
    case Resolved = 'resolved';
    case Closed = 'closed';
}
