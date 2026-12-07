<?php

namespace App\Http\Requests\Crm;

use App\Domain\Crm\Support\ConsentStateResolver;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCustomerConsentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'channel' => ['required', Rule::in(ConsentStateResolver::channels())],
            'granted' => ['required', 'boolean'],
            'source' => ['required', 'string', 'max:50'],
            'proof' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
