<?php

namespace App\Http\Requests\Crm;

class UpdateCustomerRequest extends StoreCustomerRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = parent::rules();
        $rules['type'] = ['sometimes', 'required', $rules['type'][1]];

        return $rules;
    }
}
