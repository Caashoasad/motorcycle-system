<?php

namespace App\Http\Controllers\Merchant;

use App\Enums\District;
use App\Http\Controllers\Controller;
use App\Models\Merchant;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('merchant.profile.edit', ['merchant' => $this->merchant($request)]);
    }

    public function update(Request $request): RedirectResponse
    {
        $merchant = $this->merchant($request);
        $data = $request->validate([
            'shop_name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'address' => ['required', 'string', 'max:1000'],
            'district' => ['required', 'string', Rule::enum(District::class)],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $merchant->update($data);

        return back()->with('status', __('Shop profile updated.'));
    }

    private function merchant(Request $request): Merchant
    {
        return $request->user()->merchant ?? abort(404, __('No business profile for this account.'));
    }
}
