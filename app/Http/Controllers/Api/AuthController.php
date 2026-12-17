<?php

namespace App\Http\Controllers\Api;

use App\Enums\ApprovalStatus;
use App\Enums\DriverAvailability;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'role' => ['required', Rule::in(['customer', 'driver', 'merchant'])],
            'full_name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['required_unless:role,customer', 'nullable', 'string', 'max:30', 'unique:users,phone'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'license_number' => ['required_if:role,driver', 'nullable', 'string', 'max:100', 'unique:driver_profiles,license_number'],
            'motorcycle_plate' => ['required_if:role,driver', 'nullable', 'string', 'max:50', 'unique:driver_profiles,motorcycle_plate'],
            'motorcycle_model' => ['nullable', 'string', 'max:100'],
            'shop_name' => ['required_if:role,merchant', 'nullable', 'string', 'max:150'],
            'shop_type' => ['required_if:role,merchant', 'nullable', Rule::in(['restaurant', 'shop'])],
            'shop_address' => ['required_if:role,merchant', 'nullable', 'string', 'max:500'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $role = UserRole::from($data['role']);
        $user = User::create([
            'full_name' => $data['full_name'],
            'email' => strtolower(trim($data['email'])),
            'phone' => $data['phone'] ?? null,
            'password' => $data['password'],
            'role' => $role,
            'status' => UserStatus::Active,
        ]);

        if ($role === UserRole::Driver) {
            $user->driverProfile()->create([
                'license_number' => strtoupper(trim($data['license_number'])),
                'motorcycle_plate' => strtoupper(trim($data['motorcycle_plate'])),
                'motorcycle_model' => $data['motorcycle_model'] ?? null,
                'availability' => DriverAvailability::Offline,
                'verification_status' => ApprovalStatus::Pending,
            ]);
        } elseif ($role === UserRole::Merchant) {
            $user->merchant()->create([
                'shop_name' => $data['shop_name'],
                'shop_type' => $data['shop_type'],
                'address' => $data['shop_address'],
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                'status' => ApprovalStatus::Pending,
            ]);
        }

        $token = $user->createToken('mobile-app')->plainTextToken;

        return response()->json(['token' => $token, 'user' => $this->profile($user)], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', strtolower(trim($data['email'])))->first();
        if (! $user || ! Hash::check($data['password'], $user->password) || ! $user->isActive()) {
            throw ValidationException::withMessages(['email' => 'Invalid credentials or inactive account.']);
        }

        $token = $user->createToken('mobile-app')->plainTextToken;

        return response()->json(['token' => $token, 'user' => $this->profile($user)]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['user' => $this->profile($request->user())]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Logged out']);
    }

    private function profile(User $user): array
    {
        $user->load(['driverProfile', 'merchant']);

        return [
            'id' => $user->id,
            'full_name' => $user->full_name,
            'email' => $user->email,
            'phone' => $user->phone,
            'role' => $user->role->value,
            'status' => $user->status->value,
            'driver_profile' => $user->driverProfile,
            'merchant' => $user->merchant,
        ];
    }
}
