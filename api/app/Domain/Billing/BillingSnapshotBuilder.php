<?php

namespace App\Domain\Billing;

use App\Models\BillingDocument;
use App\Models\BillingDocumentItem;
use App\Models\Company;
use App\Models\Customer;
use App\Models\MileageLog;
use App\Models\Vehicle;

final class BillingSnapshotBuilder
{
    /** @return array<string, mixed> */
    public function customerSnapshot(Customer $customer): array
    {
        return [
            'id' => $customer->id,
            'type' => $customer->type,
            'salutation' => $customer->salutation,
            'first_name' => $customer->first_name,
            'last_name' => $customer->last_name,
            'company_name' => $customer->company_name,
            'contact_person' => $customer->contact_person,
            'email' => $customer->email,
            'phone' => $customer->phone,
            'mobile' => $customer->mobile,
            'address' => $customer->address,
        ];
    }

    /** @return array<string, mixed>|null */
    public function vehicleSnapshot(?Vehicle $vehicle): ?array
    {
        if ($vehicle === null) {
            return null;
        }

        $latestMileage = MileageLog::query()
            ->where('vehicle_id', $vehicle->id)
            ->orderByDesc('recorded_at')
            ->value('km');

        return [
            'id' => $vehicle->id,
            'plate' => $vehicle->plate,
            'vin' => $vehicle->vin,
            'brand' => $vehicle->brand,
            'model' => $vehicle->model,
            'variant' => $vehicle->variant,
            'mileage_km' => $latestMileage,
        ];
    }

    /** @return array<string, mixed> */
    public function companyBillingContext(Company $company): array
    {
        return [
            'legal_name' => $company->legal_name ?? $company->name,
            'tax_number' => $company->tax_number,
            'vat_id' => $company->vat_id,
            'is_kleinunternehmer' => (bool) $company->is_kleinunternehmer,
            'address' => $company->address,
        ];
    }

    public function kleinunternehmerHint(): string
    {
        return 'Gemäß § 19 UStG wird keine Umsatzsteuer berechnet.';
    }

    /**
     * @param  iterable<BillingDocumentItem>  $items
     * @return array<string, mixed>
     */
    public function buildTotals(BillingTotalsCalculator $calculator, iterable $items, Company $company): array
    {
        $totals = $calculator->calculate($items);
        $totals['kleinunternehmer'] = (bool) $company->is_kleinunternehmer;

        if ($company->is_kleinunternehmer) {
            $totals['kleinunternehmer_hint'] = $this->kleinunternehmerHint();
        }

        return $totals;
    }

    /**
     * @return array<string, mixed>
     */
    public function canonicalPayload(BillingDocument $document): array
    {
        $document->loadMissing('items');

        return [
            'number' => $document->number,
            'type' => $document->type instanceof \BackedEnum ? $document->type->value : $document->type,
            'customer_snapshot' => $document->customer_snapshot,
            'vehicle_snapshot' => $document->vehicle_snapshot,
            'issue_date' => $document->issue_date?->toDateString(),
            'service_date' => $document->service_date?->toDateString(),
            'totals' => $document->totals,
            'items' => $document->items->map(fn (BillingDocumentItem $item): array => [
                'position' => $item->position,
                'type' => $item->type,
                'title' => $item->title,
                'qty' => (string) $item->qty,
                'unit_price_cents' => $item->unit_price_cents,
                'vat_rate' => (string) $item->vat_rate,
                'discount_percent' => (string) $item->discount_percent,
            ])->values()->all(),
            'finalized_at' => $document->finalized_at?->toIso8601String(),
        ];
    }
}
