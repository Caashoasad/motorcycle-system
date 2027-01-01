<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Address;
use App\Enums\District;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Saved delivery addresses. Exactly one address is the default once any exist. */
class AddressController extends Controller
{
    public function index(Request $request): View
    {
        $addresses = $request->user()->addresses()->orderByDesc('is_default')->latest('created_at')->get();
        $editing = $request->filled('edit') ? $addresses->firstWhere('id', (int) $request->query('edit')) : null;

        return view('customer.addresses', compact('addresses', 'editing'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $this->validated($request);

        DB::transaction(function () use ($user, $data) {
            $makeDefault = ! empty($data['is_default']) || ! $user->addresses()->exists();
            if ($makeDefault) {
                $user->addresses()->update(['is_default' => false]);
            }
            $user->addresses()->create($data + ['is_default' => $makeDefault]);
        });

        return redirect()->route('customer.addresses.index')->with('status', __('Address saved.'));
    }

    public function update(Request $request, Address $address): RedirectResponse
    {
        $this->authorizeAddress($request, $address);
        $data = $this->validated($request);

        DB::transaction(function () use ($request, $address, $data) {
            if (! empty($data['is_default'])) {
                $request->user()->addresses()->whereKeyNot($address->id)->update(['is_default' => false]);
            }
            // An address can't stop being the default by editing; pick another default instead.
            $address->update($data + ['is_default' => $address->is_default || ! empty($data['is_default'])]);
        });

        return redirect()->route('customer.addresses.index')->with('status', __('Address updated.'));
    }

    public function makeDefault(Request $request, Address $address): RedirectResponse
    {
        $this->authorizeAddress($request, $address);

        DB::transaction(function () use ($request, $address) {
            $request->user()->addresses()->update(['is_default' => false]);
            $address->update(['is_default' => true]);
        });

        return back()->with('status', __('“:name” is now your default address.', ['name' => $address->address_name]));
    }

    public function destroy(Request $request, Address $address): RedirectResponse
    {
        $this->authorizeAddress($request, $address);

        DB::transaction(function () use ($request, $address) {
            $wasDefault = $address->is_default;
            $address->delete();

            if ($wasDefault) {
                $request->user()->addresses()->latest('created_at')->first()?->update(['is_default' => true]);
            }
        });

        return back()->with('status', __('Address deleted. Past orders keep their delivery address.'));
    }

    private function authorizeAddress(Request $request, Address $address): void
    {
        abort_unless($address->user_id === $request->user()->id, 404);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'address_name' => ['required', 'string', 'max:100'],
            'full_address' => ['required', 'string', 'max:500'],
            'district' => ['required', 'string', Rule::enum(District::class)],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'is_default' => ['nullable', 'boolean'],
        ]);
        $data['is_default'] = (bool) ($data['is_default'] ?? false);

        return $data;
    }
}
