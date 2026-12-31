<?php

namespace App\Http\Requests\Auth;

use App\Enums\ShopType;
use App\Enums\UserRole;
use App\Enums\District;
use App\Support\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Self-registration for customers, drivers and merchants.
 * Admin accounts can never be created through this form.
 */
class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'phone' => $this->filled('phone') ? PhoneNumber::normalize($this->input('phone')) : null,
            'email' => $this->filled('email') ? Str::lower(trim($this->input('email'))) : null,
            'license_number' => $this->filled('license_number') ? Str::upper(trim($this->input('license_number'))) : null,
            'motorcycle_plate' => $this->filled('motorcycle_plate') ? Str::upper(trim($this->input('motorcycle_plate'))) : null,
        ]);
    }

    public function rules(): array
    {
        $selfServiceRoles = [UserRole::Customer->value, UserRole::Driver->value, UserRole::Merchant->value];

        return [
            'role' => ['required', Rule::in($selfServiceRoles)],
            'full_name' => ['required', 'string', 'max:150'],
            // Customers sign up with email only; drivers and merchants also need a phone.
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['required_unless:role,customer', 'nullable', 'string', 'regex:/^\+?[0-9]{7,15}$/', 'unique:users,phone'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],

            // Driver
            'license_number' => ['required_if:role,driver', 'nullable', 'string', 'max:100', 'unique:driver_profiles,license_number'],
            'motorcycle_plate' => ['required_if:role,driver', 'nullable', 'string', 'max:50', 'unique:driver_profiles,motorcycle_plate'],
            'motorcycle_model' => ['nullable', 'string', 'max:100'],
            'district' => ['required_if:role,driver', 'required_if:role,merchant', 'nullable', Rule::enum(District::class)],

            // Merchant
            'shop_name' => ['required_if:role,merchant', 'nullable', 'string', 'max:150'],
            'shop_type' => ['required_if:role,merchant', 'nullable', Rule::enum(ShopType::class)],
            'shop_address' => ['required_if:role,merchant', 'nullable', 'string', 'max:500'],
            'shop_description' => ['nullable', 'string', 'max:2000'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],

            'terms' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => __('Enter a valid phone number, e.g. +252 90 123 4567.'),
            'required_if' => __('The :attribute field is required.'),
            'phone.required_unless' => __('Drivers and merchants need a phone number.'),
            'email.unique' => __('An account with this email already exists. Sign in instead.'),
            'terms.accepted' => __('You must accept the terms to create an account.'),
        ];
    }

    public function attributes(): array
    {
        return [
            'shop_address' => __('shop address'),
            'shop_type' => __('business type'),
            'license_number' => __('licence number'),
        ];
    }
}
