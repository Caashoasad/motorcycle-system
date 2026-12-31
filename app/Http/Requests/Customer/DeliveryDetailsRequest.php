<?php

namespace App\Http\Requests\Customer;

use App\Enums\PaymentMethod;
use App\Models\Address;
use App\Support\PhoneNumber;
use App\Enums\District;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Shared "where to deliver and who to call" fields used by checkout and by
 * parcel/pickup requests: the drop-off address and the receiver's phone number.
 *
 * The customer either picks one of THEIR saved addresses (address_id) or types a
 * new one (optionally with GPS coordinates) and may save it for next time.
 */
abstract class DeliveryDetailsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isActive() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'contact_phone' => PhoneNumber::normalize($this->input('contact_phone')),
            'address_id' => $this->input('address_id') ?: null,
        ]);
    }

    protected function deliveryRules(): array
    {
        return [
            'address_id' => ['nullable', 'integer', Rule::exists('addresses', 'id')->where('user_id', $this->user()->id)],
            'address' => ['required_without:address_id', 'nullable', 'string', 'max:500'],
            'district' => ['required_without:address_id', 'nullable', 'string', Rule::enum(District::class)],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'contact_name' => ['required', 'string', 'max:150'],
            'contact_phone' => ['required', 'string', 'regex:/^\+?[0-9]{7,15}$/'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'save_address' => ['nullable', 'boolean'],
            'address_name' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'address.required_without' => __('Enter your delivery address or choose a saved one.'),
            'contact_phone.regex' => __('Enter a valid phone number, e.g. +252 90 123 4567.'),
            'contact_phone.required' => __('We need a phone number so the driver can reach you.'),
        ];
    }

    public function attributes(): array
    {
        return ['contact_name' => __('contact name'), 'contact_phone' => __('phone number'), 'payment_method' => __('payment method')];
    }

    /**
     * Validated data with a chosen saved address expanded into address/latitude/longitude.
     *
     * @return array<string, mixed>
     */
    public function deliveryData(): array
    {
        $data = $this->validated();

        if (! empty($data['address_id'])) {
            $saved = Address::where('user_id', $this->user()->id)->findOrFail($data['address_id']);
            $data['address'] = $saved->full_address;
            $data['latitude'] = $saved->latitude;
            $data['longitude'] = $saved->longitude;
            $data['district'] = $saved->district?->value;
        }

        $data['latitude'] = isset($data['latitude']) ? (float) $data['latitude'] : null;
        $data['longitude'] = isset($data['longitude']) ? (float) $data['longitude'] : null;
        $data['save_address'] = (bool) ($data['save_address'] ?? false);
        $data['address_name'] = $data['address_name'] ?? null;

        return $data;
    }
}
