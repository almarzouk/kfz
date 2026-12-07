<?php

namespace App\Http\Requests\Vehicles;

class UpdateVehicleRequest extends StoreVehicleRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = $this->vehicleRules();
        $rules['customer_id'] = ['sometimes', 'required', 'uuid', 'exists:customers,id'];
        $rules['plate'] = ['sometimes', 'required', 'string', 'max:20'];

        return $rules;
    }
}
