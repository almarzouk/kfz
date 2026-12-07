<?php

namespace App\Domain\Crm\Imports;

use App\Domain\Crm\Support\DuplicateCustomerDetector;
use App\Models\Customer;
use App\Models\Vehicle;

final class ImportDedupeMatcher
{
    public function __construct(private DuplicateCustomerDetector $phoneMatcher) {}

    /**
     * @param  array<string, string|null>  $mapped
     * @return array{action: string, customer: Customer|null, reason: string|null}
     */
    public function matchCustomer(array $mapped): array
    {
        $externalId = $this->value($mapped, 'external_id');

        if ($externalId !== null) {
            $existing = Customer::query()
                ->where('external_id', $externalId)
                ->first();

            if ($existing !== null) {
                return [
                    'action' => 'update',
                    'customer' => $existing,
                    'reason' => 'external_id',
                ];
            }
        }

        $phone = $this->value($mapped, 'phone');
        $mobile = $this->value($mapped, 'mobile');
        $matches = $this->phoneMatcher->findByPhone($phone, $mobile);

        if ($matches->isNotEmpty()) {
            return [
                'action' => 'update',
                'customer' => $matches->first(),
                'reason' => 'phone',
            ];
        }

        $email = $this->value($mapped, 'email');

        if ($email !== null) {
            $existing = Customer::query()
                ->whereRaw('lower(email) = ?', [strtolower($email)])
                ->first();

            if ($existing !== null) {
                return [
                    'action' => 'update',
                    'customer' => $existing,
                    'reason' => 'email',
                ];
            }
        }

        return [
            'action' => 'create',
            'customer' => null,
            'reason' => null,
        ];
    }

    public function vehicleExists(?string $plate): bool
    {
        $normalized = $this->normalizePlate($plate);

        if ($normalized === null) {
            return false;
        }

        return Vehicle::query()
            ->whereRaw('upper(replace(plate, \' \', \'\')) = ?', [$normalized])
            ->exists();
    }

    /**
     * @param  array<string, string|null>  $mapped
     */
    public function value(array $mapped, string $field): ?string
    {
        $value = $mapped[$field] ?? null;

        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    public function normalizePlate(?string $plate): ?string
    {
        if ($plate === null || trim($plate) === '') {
            return null;
        }

        return strtoupper(str_replace(' ', '', $plate));
    }

    /**
     * @param  array<string, string|null>  $mapped
     * @return list<string>
     */
    public function validateRow(array $mapped): array
    {
        $errors = [];

        $hasIdentity = $this->value($mapped, 'external_id') !== null
            || $this->value($mapped, 'company_name') !== null
            || ($this->value($mapped, 'first_name') !== null && $this->value($mapped, 'last_name') !== null)
            || $this->value($mapped, 'phone') !== null
            || $this->value($mapped, 'mobile') !== null
            || $this->value($mapped, 'email') !== null;

        if (! $hasIdentity) {
            $errors[] = 'Mindestens Kundennummer, Name/Firma oder Kontaktdaten erforderlich.';
        }

        $email = $this->value($mapped, 'email');

        if ($email !== null && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'E-Mail-Adresse ist ungültig.';
        }

        $type = strtolower((string) ($this->value($mapped, 'type') ?? 'private'));

        if (! in_array($type, ['private', 'business', 'privat', 'gewerblich', 'firma'], true)) {
            $errors[] = 'Kundentyp ist ungültig.';
        }

        return $errors;
    }

    /**
     * @param  array<string, string|null>  $mapped
     * @return array<string, mixed>
     */
    public function customerPayload(array $mapped): array
    {
        $type = strtolower((string) ($this->value($mapped, 'type') ?? 'private'));
        $type = in_array($type, ['business', 'gewerblich', 'firma'], true) ? 'business' : 'private';

        return [
            'type' => $type,
            'first_name' => $type === 'private' ? $this->value($mapped, 'first_name') : null,
            'last_name' => $type === 'private' ? $this->value($mapped, 'last_name') : null,
            'company_name' => $type === 'business'
                ? ($this->value($mapped, 'company_name') ?? $this->value($mapped, 'last_name'))
                : $this->value($mapped, 'company_name'),
            'email' => $this->value($mapped, 'email'),
            'phone' => $this->value($mapped, 'phone'),
            'mobile' => $this->value($mapped, 'mobile'),
            'external_id' => $this->value($mapped, 'external_id'),
            'source' => 'import',
        ];
    }

    /**
     * @param  array<string, string|null>  $mapped
     * @return array<string, string>|null
     */
    public function vehiclePayload(array $mapped): ?array
    {
        $plate = $this->value($mapped, 'vehicle_plate');

        if ($plate === null) {
            return null;
        }

        return [
            'plate' => strtoupper($plate),
            'brand' => $this->value($mapped, 'vehicle_brand') ?? '',
            'model' => $this->value($mapped, 'vehicle_model') ?? '',
            'vin' => $this->value($mapped, 'vehicle_vin') ?? '',
            'status' => 'active',
        ];
    }
}
