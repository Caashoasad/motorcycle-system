<?php

namespace App\Http\Requests\Customer;

/** Food / shopping checkout: delivery address + phone + payment. */
class CheckoutRequest extends DeliveryDetailsRequest
{
    public function rules(): array
    {
        return $this->deliveryRules();
    }
}
