<?php

namespace App\Domain\Portal\Gdpr;

use App\Domain\Billing\Media\ArchiveBillingDocumentPdf;
use App\Domain\Billing\States\BillingDocumentStatus;
use App\Domain\Billing\States\BillingDocumentType;
use App\Domain\Crm\Support\ConsentStateResolver;
use App\Models\BillingDocument;
use App\Models\Customer;
use App\Models\Vehicle;
use Illuminate\Support\Collection;
use RuntimeException;
use ZipArchive;

final class ExportCustomerData
{
    public function __construct(
        private readonly ConsentStateResolver $consentStateResolver,
        private readonly ArchiveBillingDocumentPdf $archiveBillingDocumentPdf,
    ) {}

    public function toZipPath(Customer $customer): string
    {
        $payload = $this->buildPayload($customer);
        $documents = $this->portalVisibleDocuments($customer);

        $directory = storage_path('app/exports');
        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $zipPath = $directory.'/customer-'.$customer->id.'-'.now()->format('YmdHis').'.zip';
        $zip = new ZipArchive;

        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Export-ZIP konnte nicht erstellt werden.');
        }

        $zip->addFromString(
            'export.json',
            json_encode($payload, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
        );

        foreach ($documents as $document) {
            try {
                if ($document->pdf_media_id === null) {
                    continue;
                }

                $pdfBytes = $this->archiveBillingDocumentPdf->read($document);
                $filename = ($document->number ?? $document->id).'.pdf';
                $zip->addFromString('invoices/'.$filename, $pdfBytes);
            } catch (RuntimeException) {
                continue;
            }
        }

        $zip->close();

        return $zipPath;
    }

    /** @return array<string, mixed> */
    public function buildPayload(Customer $customer): array
    {
        $customer->loadMissing(['vehicles', 'consents']);

        return [
            'exported_at' => now()->toIso8601String(),
            'customer' => [
                'id' => $customer->id,
                'type' => $customer->type,
                'email' => $customer->email,
                'phone' => $customer->phone,
                'mobile' => $customer->mobile,
                'address' => $customer->address,
            ],
            'consents' => $this->consentStateResolver->latestByChannel($customer),
            'vehicles' => $customer->vehicles->map(fn (Vehicle $vehicle): array => [
                'id' => $vehicle->id,
                'plate' => $vehicle->plate,
                'brand' => $vehicle->brand,
                'model' => $vehicle->model,
                'vin' => $vehicle->vin,
            ])->values()->all(),
            'invoices' => $this->portalVisibleDocuments($customer)->map(fn (BillingDocument $document): array => [
                'id' => $document->id,
                'number' => $document->number,
                'type' => $document->type instanceof \BackedEnum ? $document->type->value : (string) $document->type,
                'status' => $document->status instanceof \BackedEnum ? $document->status->value : (string) $document->status,
                'issue_date' => $document->issue_date?->toDateString(),
                'totals' => $document->totals,
            ])->values()->all(),
        ];
    }

    /** @return Collection<int, BillingDocument> */
    private function portalVisibleDocuments(Customer $customer)
    {
        return BillingDocument::query()
            ->where('customer_id', $customer->id)
            ->where('status', '!=', BillingDocumentStatus::Draft->value)
            ->whereIn('type', [
                BillingDocumentType::Invoice->value,
                BillingDocumentType::CreditNote->value,
                BillingDocumentType::PaymentReminder->value,
                BillingDocumentType::DunningNotice->value,
            ])
            ->orderByDesc('issue_date')
            ->get();
    }
}
