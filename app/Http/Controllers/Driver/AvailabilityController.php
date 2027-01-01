<?php

namespace App\Http\Controllers\Driver;

use App\Enums\ApprovalStatus;
use App\Enums\DriverAvailability;
use App\Http\Controllers\Controller;
use App\Models\Delivery;
use App\Services\Delivery\DeliveryWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Go online (available) or offline. "Busy" is set automatically while on a job. */
class AvailabilityController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'availability' => ['required', Rule::in([DriverAvailability::Available->value, DriverAvailability::Offline->value])],
        ]);

        $driver = $request->user();
        $profile = $driver->driverProfile;

        if (! $profile || $profile->verification_status !== ApprovalStatus::Approved) {
            return back()->withErrors(['workflow' => __('You can go online once an admin has verified your profile.')]);
        }

        if (Delivery::where('driver_id', $driver->id)->whereIn('delivery_status', DeliveryWorkflow::ACTIVE_DELIVERY)->exists()) {
            return back()->withErrors(['workflow' => __('Finish or decline your current job before changing your status.')]);
        }

        $profile->update(['availability' => $data['availability']]);

        return back()->with('status', $data['availability'] === 'available'
            ? __('You are online. New jobs will appear here.')
            : __('You are offline. You will not receive new jobs.'));
    }
}
