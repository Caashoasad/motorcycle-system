<?php

namespace App\Http\Requests\Customer;

use App\Support\PhoneNumber;
use App\Enums\District;
use Illuminate\Validation\Rule;

/**
 * Parcel delivery / personal pickup: pickup address + pickup contact phone,
 * and the drop-off address + receiver phone from DeliveryDetailsRequest.
 */
class DeliveryRequestRequest extends DeliveryDetailsRequest
{
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $this->merge([
            'pickup_contact_phone' => PhoneNumber::normalize($this->input('pickup_contact_phone')),
        ]);
    }

    public function rules(): array
    {
        return $this->deliveryRules() + [
            'pickup_address' => ['required', 'string', 'max:500'],
            'pickup_district' => ['required', 'string', Rule::enum(District::class)],
            'pickup_latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:pickup_longitude'],
            'pickup_longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:pickup_latitude'],
            'pickup_contact_name' => ['required', 'string', 'max:150'],
            'pickup_contact_phone' => ['required', 'string', 'regex:/^\+?[0-9]{7,15}$/'],
        ];
    }

    public function messages(): array
    {
        return parent::messages() + [
            'pickup_contact_phone.regex' => __('Enter a valid pickup phone number, e.g. +252 90 123 4567.'),
            'pickup_address.required' => __('Enter where the driver should pick up.'),
        ];
    }

    public function attributes(): array
    {
        return parent::attributes() + [
            'pickup_contact_name' => __('pickup contact name'),
            'pickup_contact_phone' => __('pickup phone number'),
        ];
    }

    public function deliveryData(): array
    {
        $data = parent::deliveryData();
        $data['pickup_latitude'] = isset($data['pickup_latitude']) ? (float) $data['pickup_latitude'] : null;
        $data['pickup_longitude'] = isset($data['pickup_longitude']) ? (float) $data['pickup_longitude'] : null;

        return $data;
    }
}
