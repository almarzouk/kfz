<?php

namespace App\Http\Requests\Onboarding;

use Illuminate\Foundation\Http\FormRequest;

class UpdateOnboardingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'workshop_data' => ['sometimes', 'array'],
            'workshop_data.name' => ['sometimes', 'string', 'max:120'],
            'workshop_data.legal_name' => ['sometimes', 'string', 'max:160'],
            'workshop_data.phone' => ['sometimes', 'nullable', 'string', 'max:40'],
            'workshop_data.email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'workshop_data.website' => ['sometimes', 'nullable', 'string', 'max:255'],
            'workshop_data.address' => ['sometimes', 'array'],
            'workshop_data.address.street' => ['sometimes', 'string', 'max:160'],
            'workshop_data.address.postal_code' => ['sometimes', 'string', 'max:16'],
            'workshop_data.address.city' => ['sometimes', 'string', 'max:120'],
            'logo' => ['sometimes', 'array'],
            'logo.url' => ['sometimes', 'nullable', 'url', 'max:500'],
            'logo.skipped' => ['sometimes', 'boolean'],
            'opening_hours' => ['sometimes', 'array'],
            'tax_number' => ['sometimes', 'array'],
            'tax_number.tax_number' => ['sometimes', 'nullable', 'string', 'max:64'],
            'tax_number.vat_id' => ['sometimes', 'nullable', 'string', 'max:32'],
            'tax_number.is_kleinunternehmer' => ['sometimes', 'boolean'],
            'invite_team' => ['sometimes', 'array'],
            'invite_team.skipped' => ['sometimes', 'boolean'],
            'invite_team.invited' => ['sometimes', 'boolean'],
            'invite_team.emails' => ['sometimes', 'array'],
            'invite_team.emails.*' => ['email'],
        ];
    }
}
