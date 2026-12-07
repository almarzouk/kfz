<?php

namespace App\Http\Requests\Vehicles;

use App\Domain\Vehicles\Support\VinValidator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreVehicleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return $this->vehicleRules();
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $vin = $this->input('vin');

            if ($vin !== null && $vin !== '' && ! app(VinValidator::class)->isValid($vin)) {
                $validator->errors()->add('vin', 'FIN/VIN-Prüfziffer ist ungültig.');
            }
        });
    }

    /** @return array<string, mixed> */
    protected function vehicleRules(): array
    {
        return [
            'customer_id' => ['required', 'uuid', 'exists:customers,id'],
            'plate' => ['required', 'string', 'max:20'],
            'vin' => ['nullable', 'string', 'size:17'],
            'hsn' => ['nullable', 'string', 'max:4'],
            'tsn' => ['nullable', 'string', 'max:3'],
            'brand' => ['nullable', 'string', 'max:120'],
            'model' => ['nullable', 'string', 'max:120'],
            'variant' => ['nullable', 'string', 'max:120'],
            'first_registration' => ['nullable', 'date'],
            'fuel_type' => ['nullable', 'string', 'max:50'],
            'engine_code' => ['nullable', 'string', 'max:50'],
            'power_kw' => ['nullable', 'integer', 'min:1', 'max:2000'],
            'transmission' => ['nullable', 'string', 'max:50'],
            'color' => ['nullable', 'string', 'max:50'],
            'next_hu_at' => ['nullable', 'date'],
            'tire_size_front' => ['nullable', 'string', 'max:30'],
            'tire_size_rear' => ['nullable', 'string', 'max:30'],
            'oil_spec' => ['nullable', 'string', 'max:80'],
            'battery_installed_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'status' => ['nullable', Rule::in(['active', 'sold', 'scrapped'])],
        ];
    }
}
