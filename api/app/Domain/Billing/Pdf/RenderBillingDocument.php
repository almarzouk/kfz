<?php

namespace App\Domain\Billing\Pdf;

use App\Domain\Billing\BillingSnapshotBuilder;
use App\Domain\Billing\States\BillingDocumentType;
use App\Models\BillingDocument;
use App\Models\Company;
use App\Models\Customer;
use App\Support\Pdf\GotenbergClient;
use Illuminate\Support\Facades\View;

final class RenderBillingDocument
{
    public function __construct(
        private readonly GotenbergClient $gotenbergClient,
        private readonly BillingSnapshotBuilder $snapshotBuilder,
    ) {}

    public function renderHtml(BillingDocument $document, ?Company $company = null): string
    {
        $document->loadMissing(['items', 'customer', 'vehicle']);

        $company ??= Company::query()->findOrFail($document->company_id);

        $customerSnapshot = $document->customer_snapshot
            ?? ($document->customer instanceof Customer
                ? $this->snapshotBuilder->customerSnapshot($document->customer)
                : []);

        $vehicleSnapshot = $document->vehicle_snapshot
            ?? $this->snapshotBuilder->vehicleSnapshot($document->vehicle);

        return View::make('pdf.billing.document', [
            'document' => $document,
            'company' => $company,
            'customerSnapshot' => $customerSnapshot,
            'vehicleSnapshot' => $vehicleSnapshot,
            'documentTitle' => $this->documentTitle($document),
            'generatedAt' => now(),
        ])->render();
    }

    public function renderPdf(BillingDocument $document, ?Company $company = null): string
    {
        return $this->gotenbergClient->renderHtml($this->renderHtml($document, $company));
    }

    public function documentTitle(BillingDocument $document): string
    {
        $type = $document->type instanceof BillingDocumentType
            ? $document->type
            : BillingDocumentType::tryFrom((string) $document->type);

        return match ($type) {
            BillingDocumentType::Quote => 'Kostenvoranschlag / Angebot',
            BillingDocumentType::CreditNote => 'Gutschrift',
            BillingDocumentType::OrderConfirmation => 'Auftragsbestätigung',
            BillingDocumentType::PaymentReminder => 'Zahlungserinnerung',
            BillingDocumentType::DunningNotice => 'Mahnung',
            default => 'Rechnung',
        };
    }
}
