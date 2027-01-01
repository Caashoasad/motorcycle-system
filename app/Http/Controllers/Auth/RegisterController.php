<?php

namespace App\Http\Controllers\Auth;

use App\Enums\ApprovalStatus;
use App\Enums\DriverAvailability;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RegisterController extends Controller
{
    public function create(Request $request): View
    {
        $role = in_array($request->query('as'), ['customer', 'driver', 'merchant'], true)
            ? $request->query('as')
            : 'customer';

        return view('auth.register', ['selectedRole' => old('role', $role)]);
    }

    /**
     * Creates the user and, for drivers/merchants, their pending profile in one
     * transaction, so a failure never leaves a half-registered account.
     */
    public function store(RegisterRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $role = UserRole::from($data['role']);

        $user = DB::transaction(function () use ($data, $role) {
            $user = User::create([
                'full_name' => $data['full_name'],
                'phone' => $data['phone'] ?? null,
                'email' => $data['email'],
                'password' => $data['password'], // hashed by the model cast
                'role' => $role,
                'status' => UserStatus::Active,
            ]);

            if ($role === UserRole::Driver) {
                $user->driverProfile()->create([
                    'license_number' => $data['license_number'],
                    'motorcycle_plate' => $data['motorcycle_plate'],
                    'motorcycle_model' => $data['motorcycle_model'] ?? null,
                    'district' => $data['district'] ?? null,
                    'availability' => DriverAvailability::Offline,
                    'verification_status' => ApprovalStatus::Pending,
                ]);
            }

            if ($role === UserRole::Merchant) {
                $user->merchant()->create([
                    'shop_name' => $data['shop_name'],
                    'shop_type' => $data['shop_type'],
                    'description' => $data['shop_description'] ?? null,
                    'address' => $data['shop_address'],
                    'district' => $data['district'] ?? null,
                    'latitude' => $data['latitude'] ?? null,
                    'longitude' => $data['longitude'] ?? null,
                    'status' => ApprovalStatus::Pending,
                ]);
            }

            return $user;
        });

        event(new Registered($user));

        Auth::login($user);
        $request->session()->regenerate();

        $message = match ($role) {
            UserRole::Driver => 'Account created. Your driver profile is pending admin verification.',
            UserRole::Merchant => 'Account created. Your business is pending admin approval.',
            default => __('Welcome to :brand, :name!', ['brand' => config('mdms.brand.name'), 'name' => $user->full_name]),
        };

        // A guest who was sent here from "Order now" goes straight back to ordering.
        $redirect = $role === UserRole::Customer
            ? redirect()->intended(route('dashboard'))
            : redirect()->route('dashboard');

        return $redirect->with('status', $message);
    }
}
