<?php

namespace App\Support\Platform;

use App\Models\Company;

final class OnboardingChecklist
{
    public const STEP_WORKSHOP_DATA = 'workshop_data';

    public const STEP_LOGO = 'logo';

    public const STEP_OPENING_HOURS = 'opening_hours';

    public const STEP_TAX_NUMBER = 'tax_number';

    public const STEP_INVITE_TEAM = 'invite_team';

    /** @return list<string> */
    public static function stepKeys(): array
    {
        return [
            self::STEP_WORKSHOP_DATA,
            self::STEP_LOGO,
            self::STEP_OPENING_HOURS,
            self::STEP_TAX_NUMBER,
            self::STEP_INVITE_TEAM,
        ];
    }

    /** @return array<string, mixed> */
    public static function initialState(): array
    {
        $steps = [];

        foreach (self::stepKeys() as $key) {
            $steps[$key] = [
                'completed' => false,
                'completed_at' => null,
            ];
        }

        return [
            'completed' => false,
            'steps' => $steps,
            'data' => [],
        ];
    }

    /** @return array<string, mixed> */
    private static function settingsArray(Company $company): array
    {
        $settings = $company->settings;

        return is_array($settings) ? $settings : [];
    }

    /** @return array<string, mixed> */
    public static function summaryForCompany(Company $company): array
    {
        $settings = self::settingsArray($company);
        /** @var array<string, mixed> $onboarding */
        $onboarding = $settings['onboarding'] ?? self::initialState();
        /** @var array<string, array{completed?: bool, completed_at?: string|null}> $steps */
        $steps = $onboarding['steps'] ?? self::initialState()['steps'];

        $completedCount = collect($steps)->filter(
            fn (array $step): bool => (bool) ($step['completed'] ?? false),
        )->count();

        $total = count(self::stepKeys());

        return [
            'required' => $company->onboarded_at === null,
            'completed' => $company->onboarded_at !== null,
            'progress_percent' => $total > 0 ? (int) round(($completedCount / $total) * 100) : 0,
            'steps' => collect(self::stepKeys())->map(function (string $key) use ($steps): array {
                $step = $steps[$key] ?? ['completed' => false, 'completed_at' => null];

                return [
                    'key' => $key,
                    'label' => self::labelFor($key),
                    'completed' => (bool) ($step['completed'] ?? false),
                    'completed_at' => $step['completed_at'] ?? null,
                ];
            })->values()->all(),
        ];
    }

    /** @return array<string, mixed> */
    public static function detailForCompany(Company $company): array
    {
        $settings = self::settingsArray($company);
        /** @var array<string, mixed> $onboarding */
        $onboarding = $settings['onboarding'] ?? self::initialState();

        return array_merge(self::summaryForCompany($company), [
            'data' => $onboarding['data'] ?? [],
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public static function applyUpdate(Company $company, array $payload): array
    {
        $settings = self::settingsArray($company);
        /** @var array<string, mixed> $onboarding */
        $onboarding = $settings['onboarding'] ?? self::initialState();
        /** @var array<string, mixed> $data */
        $data = $onboarding['data'] ?? [];
        /** @var array<string, array{completed?: bool, completed_at?: string|null}> $steps */
        $steps = $onboarding['steps'] ?? self::initialState()['steps'];

        if (isset($payload['workshop_data']) && is_array($payload['workshop_data'])) {
            self::applyWorkshopData($company, $payload['workshop_data']);
            $data['workshop_data'] = $payload['workshop_data'];
            $steps[self::STEP_WORKSHOP_DATA] = self::markCompleted($steps[self::STEP_WORKSHOP_DATA] ?? []);
        }

        if (isset($payload['logo']) && is_array($payload['logo'])) {
            $data['logo'] = $payload['logo'];
            if (! empty($payload['logo']['skipped']) || ! empty($payload['logo']['url'])) {
                $steps[self::STEP_LOGO] = self::markCompleted($steps[self::STEP_LOGO] ?? []);
            }
        }

        if (isset($payload['opening_hours']) && is_array($payload['opening_hours'])) {
            $settings['opening_hours'] = $payload['opening_hours'];
            $data['opening_hours'] = $payload['opening_hours'];
            $steps[self::STEP_OPENING_HOURS] = self::markCompleted($steps[self::STEP_OPENING_HOURS] ?? []);
        }

        if (isset($payload['tax_number']) && is_array($payload['tax_number'])) {
            self::applyTaxData($company, $payload['tax_number']);
            $data['tax_number'] = $payload['tax_number'];
            $steps[self::STEP_TAX_NUMBER] = self::markCompleted($steps[self::STEP_TAX_NUMBER] ?? []);
        }

        if (isset($payload['invite_team']) && is_array($payload['invite_team'])) {
            $data['invite_team'] = $payload['invite_team'];
            if (! empty($payload['invite_team']['skipped']) || ! empty($payload['invite_team']['invited'])) {
                $steps[self::STEP_INVITE_TEAM] = self::markCompleted($steps[self::STEP_INVITE_TEAM] ?? []);
            }
        }

        $onboarding['steps'] = $steps;
        $onboarding['data'] = $data;
        $onboarding['completed'] = collect($steps)->every(
            fn (array $step): bool => (bool) ($step['completed'] ?? false),
        );

        $settings['onboarding'] = $onboarding;
        $company->settings = $settings;

        if ($onboarding['completed'] && $company->onboarded_at === null) {
            $company->onboarded_at = now();
        }

        $company->save();

        return self::detailForCompany($company->refresh());
    }

    /** @param  array<string, mixed>  $workshopData */
    private static function applyWorkshopData(Company $company, array $workshopData): void
    {
        if (isset($workshopData['name']) && is_string($workshopData['name'])) {
            $company->name = $workshopData['name'];
        }

        if (isset($workshopData['legal_name']) && is_string($workshopData['legal_name'])) {
            $company->legal_name = $workshopData['legal_name'];
        }

        if (isset($workshopData['phone']) && is_string($workshopData['phone'])) {
            $company->phone = $workshopData['phone'];
        }

        if (isset($workshopData['email']) && is_string($workshopData['email'])) {
            $company->email = $workshopData['email'];
        }

        if (isset($workshopData['website']) && is_string($workshopData['website'])) {
            $company->website = $workshopData['website'];
        }

        if (isset($workshopData['address']) && is_array($workshopData['address'])) {
            $company->address = $workshopData['address'];
        }
    }

    /** @param  array<string, mixed>  $taxData */
    private static function applyTaxData(Company $company, array $taxData): void
    {
        if (isset($taxData['tax_number']) && is_string($taxData['tax_number'])) {
            $company->tax_number = $taxData['tax_number'];
        }

        if (isset($taxData['vat_id']) && is_string($taxData['vat_id'])) {
            $company->vat_id = $taxData['vat_id'];
        }

        if (array_key_exists('is_kleinunternehmer', $taxData)) {
            $company->is_kleinunternehmer = (bool) $taxData['is_kleinunternehmer'];
        }
    }

    /** @param  array{completed?: bool, completed_at?: string|null}  $step
     * @return array{completed: bool, completed_at: string}
     */
    private static function markCompleted(array $step): array
    {
        return [
            'completed' => true,
            'completed_at' => now()->toIso8601String(),
        ];
    }

    private static function labelFor(string $key): string
    {
        return match ($key) {
            self::STEP_WORKSHOP_DATA => 'Werkstatt-Daten',
            self::STEP_LOGO => 'Logo',
            self::STEP_OPENING_HOURS => 'Öffnungszeiten',
            self::STEP_TAX_NUMBER => 'Steuernummer',
            self::STEP_INVITE_TEAM => 'Team einladen',
            default => $key,
        };
    }
}
