<?php

namespace App\Http\Requests\Crm;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MergeCustomersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'source_id' => ['required', 'uuid', Rule::exists('customers', 'id')],
            'target_id' => ['required', 'uuid', 'different:source_id', Rule::exists('customers', 'id')],
        ];
    }
}
