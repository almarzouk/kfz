<?php

namespace App\Http\Requests\Vehicles;

use App\Models\MileageLog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMileageLogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'km' => ['required', 'integer', 'min:0', 'max:2000000'],
            'recorded_at' => ['nullable', 'date'],
            'source' => ['nullable', Rule::in([
                MileageLog::SOURCE_RECEPTION,
                MileageLog::SOURCE_INVOICE,
                MileageLog::SOURCE_PORTAL,
                MileageLog::SOURCE_MANUAL,
            ])],
        ];
    }
}
