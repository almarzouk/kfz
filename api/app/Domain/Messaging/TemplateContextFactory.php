<?php

namespace App\Domain\Messaging;

use App\Domain\Crm\Support\CustomerDisplayName;
use App\Models\AutomationOccurrence;
use App\Models\BillingDocument;
use App\Models\Company;
use App\Models\Customer;
use App\Models\ServiceRecord;
use App\Models\Vehicle;
use App\Support\Platform\DefaultCompanySettings;

final class TemplateContextFactory
{
    public function __construct(
        private readonly BookingLinkBuilder $bookingLinkBuilder,
        private readonly OpeningHoursFormatter $openingHoursFormatter,
    ) {}

    /**
     * @return array<string, string>
     */
    public function forOccurrence(AutomationOccurrence $occurrence, ?Company $company = null): array
    {
        $occurrence->loadMissing('rule');
        $company ??= Company::query()->find($occurrence->company_id);

        $customer = $this->resolveCustomer($occurrence);
        $vehicle = $this->resolveVehicle($occurrence);
        $invoice = $this->resolveInvoice($occurrence);

        return $this->build(
            company: $company,
            customer: $customer,
            vehicle: $vehicle,
            invoice: $invoice,
            dueDate: $occurrence->anchor_date?->format('d.m.Y') ?? '',
        );
    }

    /**
     * @return array<string, string>
     */
    public function build(
        ?Company $company,
        ?Customer $customer = null,
        ?Vehicle $vehicle = null,
        ?BillingDocument $invoice = null,
        string $dueDate = '',
    ): array {
        $settings = is_array($company?->settings) ? $company->settings : [];
        $openingHours = is_array($settings['opening_hours'] ?? null)
            ? $settings['opening_hours']
            : DefaultCompanySettings::defaultOpeningHours();

        $totals = is_array($invoice?->totals) ? $invoice->totals : [];
        $totalCents = (int) ($totals['gross_cents'] ?? $totals['total_cents'] ?? 0);

        return [
            'customer.name' => $customer !== null ? CustomerDisplayName::for($customer) : '',
            'vehicle.plate' => $vehicle?->plate ?? '',
            'vehicle.model' => trim(($vehicle?->brand ?? '').' '.($vehicle?->model ?? '')),
            'due_date' => $dueDate,
            'booking_link' => $vehicle !== null && $company !== null
                ? $this->bookingLinkBuilder->forVehicle($company, $vehicle)
                : '',
            'workshop.name' => $company?->name ?? '',
            'workshop.phone' => $company?->phone ?? '',
            'workshop.hours' => $this->openingHoursFormatter->format($openingHours),
            'invoice.number' => $invoice?->number ?? '',
            'invoice.due_date' => $invoice?->due_date?->format('d.m.Y') ?? '',
            'invoice.total' => $totalCents > 0
                ? number_format($totalCents / 100, 2, ',', '.').' €'
                : '',
        ];
    }

    private function resolveCustomer(AutomationOccurrence $occurrence): ?Customer
    {
        return match ($occurrence->subject_type) {
            'customer' => Customer::query()->find($occurrence->subject_id),
            'vehicle' => Vehicle::query()->find($occurrence->subject_id)?->customer,
            'service_record' => ServiceRecord::query()->find($occurrence->subject_id)?->customer,
            'billing_document' => BillingDocument::query()->find($occurrence->subject_id)?->customer,
            default => null,
        };
    }

    private function resolveVehicle(AutomationOccurrence $occurrence): ?Vehicle
    {
        return match ($occurrence->subject_type) {
            'vehicle' => Vehicle::query()->find($occurrence->subject_id),
            'service_record' => ServiceRecord::query()->find($occurrence->subject_id)?->vehicle,
            'billing_document' => BillingDocument::query()->find($occurrence->subject_id)?->vehicle,
            default => null,
        };
    }

    private function resolveInvoice(AutomationOccurrence $occurrence): ?BillingDocument
    {
        if ($occurrence->subject_type === 'billing_document') {
            return BillingDocument::query()->find($occurrence->subject_id);
        }

        return null;
    }
}
