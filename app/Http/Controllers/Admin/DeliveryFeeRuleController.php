<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderType;
use App\Http\Controllers\Controller;
use App\Models\DeliveryFeeRule;
use App\Services\AdminActivityLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeliveryFeeRuleController extends Controller
{
    public function index(): View
    {
        $rules = DeliveryFeeRule::query()
            ->orderByDesc('effective_from')
            ->orderByDesc('id')
            ->get();

        return view('admin.delivery-fees.index', compact('rules'));
    }

    public function store(Request $request, AdminActivityLogger $logger): RedirectResponse
    {
        $data = $request->validate([
            'service_type' => ['required', 'in:'.implode(',', OrderType::values())],
            'base_fee' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'price_per_km' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'min_fee' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'effective_from' => ['required', 'date', 'after:now'],
        ]);

        DB::transaction(function () use ($data, $request, $logger): void {
            $startsAt = now()->parse($data['effective_from']);
            $existingRules = DeliveryFeeRule::query()
                ->where('service_type', $data['service_type'])
                ->where('is_active', true)
                ->orderBy('effective_from')
                ->lockForUpdate()
                ->get();

            foreach ($existingRules as $rule) {
                if ($rule->effective_from->greaterThanOrEqualTo($startsAt)) {
                    throw ValidationException::withMessages([
                        'effective_from' => __('A rule for this service is already scheduled at or after this time.'),
                    ]);
                }

                if ($rule->effective_to === null || $rule->effective_to->greaterThanOrEqualTo($startsAt)) {
                    $endsAt = $startsAt->copy()->subSecond();
                    if ($endsAt->lessThan($rule->effective_from)) {
                        throw ValidationException::withMessages([
                            'effective_from' => __('The new rule must start after the current rule has begun.'),
                        ]);
                    }
                    $rule->update(['effective_to' => $endsAt]);
                }
            }

            $rule = DeliveryFeeRule::create([
                'service_type' => $data['service_type'],
                'base_fee' => $data['base_fee'],
                'price_per_km' => $data['price_per_km'],
                'min_fee' => $data['min_fee'],
                'effective_from' => $startsAt,
                'is_active' => true,
            ]);

            $logger->log(
                $request->user(),
                'delivery_fee.created',
                "Scheduled a {$data['service_type']} fee rule #{$rule->id}",
            );
        });

        return back()->with('status', __('Delivery fee rule scheduled.'));
    }
}
