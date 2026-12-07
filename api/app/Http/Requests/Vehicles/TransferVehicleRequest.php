<?php

namespace App\Http\Requests\Vehicles;

use Illuminate\Foundation\Http\FormRequest;

class TransferVehicleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'to_customer_id' => ['required', 'uuid', 'exists:customers,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
