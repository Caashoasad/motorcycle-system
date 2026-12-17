<?php

namespace App\Services;

use App\Models\AdminActivityLog;
use App\Models\User;
use Illuminate\Http\Request;

/** Writes rows to admin_activity_logs. Non-admin users are ignored. */
class AdminActivityLogger
{
    public function __construct(private readonly Request $request) {}

    public function log(User $admin, string $action, ?string $description = null): void
    {
        if (! $admin->isAdmin()) {
            return;
        }

        AdminActivityLog::create([
            'admin_id' => $admin->id,
            'action' => $action,
            'description' => $description,
            'ip_address' => $this->request->ip(),
        ]);
    }
}
