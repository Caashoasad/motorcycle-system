<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ApprovalStatus;
use App\Enums\DriverAvailability;
use App\Http\Controllers\Controller;
use App\Models\DriverProfile;
use App\Services\AdminActivityLogger;
use App\Services\Notifier;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DriverController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(ApprovalStatus::class)],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $like = '%'.addcslashes($filters['q'] ?? '', '%_\\').'%';

        $drivers = DriverProfile::with('user')
            ->when($filters['status'] ?? null, fn (Builder $b, $s) => $b->where('verification_status', $s))
            ->when($filters['q'] ?? null, fn (Builder $b) => $b->where(fn (Builder $w) => $w
                ->where('license_number', 'like', $like)
                ->orWhere('motorcycle_plate', 'like', $like)
                ->orWhereHas('user', fn (Builder $u) => $u->where('full_name', 'like', $like)->orWhere('phone', 'like', $like))))
            // Pending first, then newest.
            ->orderByRaw("CASE verification_status WHEN 'pending' THEN 0 ELSE 1 END")
            ->latest('created_at')
            ->paginate(20)
            ->withQueryString();

        $counts = DriverProfile::selectRaw('verification_status, COUNT(*) as total')
            ->groupBy('verification_status')->pluck('total', 'verification_status');

        return view('admin.drivers.index', compact('drivers', 'counts', 'filters'));
    }

    public function approve(Request $request, DriverProfile $driver, AdminActivityLogger $log, Notifier $notifier): RedirectResponse
    {
        $driver->update(['verification_status' => ApprovalStatus::Approved]);

        $log->log($request->user(), 'driver.approved', "Approved driver #{$driver->id} {$driver->user->full_name} ({$driver->motorcycle_plate})");
        $notifier->send($driver->user_id, 'You are verified!',
            'Your driver account has been approved. Go online from your dashboard to start receiving deliveries.');

        return back()->with('status', __(':name is now a verified driver.', ['name' => $driver->user->full_name]));
    }

    public function reject(Request $request, DriverProfile $driver, AdminActivityLogger $log, Notifier $notifier): RedirectResponse
    {
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:500']]);

        $driver->update([
            'verification_status' => ApprovalStatus::Rejected,
            'availability' => DriverAvailability::Offline,
        ]);

        $reason = $data['reason'] ?? null;
        $log->log($request->user(), 'driver.rejected', "Rejected driver #{$driver->id} {$driver->user->full_name}".($reason ? ": {$reason}" : ''));
        $notifier->send($driver->user_id, 'Driver verification not approved',
            'Your driver registration was not approved'.($reason ? ": {$reason}" : '.').' Please contact support to update your details.');

        return back()->with('status', __('The registration of :name was rejected.', ['name' => $driver->user->full_name]));
    }
}
