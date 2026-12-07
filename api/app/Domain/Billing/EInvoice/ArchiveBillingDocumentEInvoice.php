<?php

namespace App\Domain\Billing\EInvoice;

use App\Domain\Billing\States\BillingDocumentType;
use App\Domain\Platform\Features\FeatureResolver;
use App\Models\BillingDocument;
use App\Models\BillingDocumentFile;
use App\Models\Company;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class ArchiveBillingDocumentEInvoice
{
    public function __construct(
        private readonly En16931XmlBuilder $en16931XmlBuilder,
        private readonly XRechnungUblBuilder $xRechnungUblBuilder,
        private readonly FeatureResolver $featureResolver,
    ) {}

    public function archiveIfEnabled(Company $company, BillingDocument $document): ?BillingDocumentFile
    {
        if (! $this->featureResolver->resolve($company, 'e_invoice_xml')) {
            return null;
        }

        $type = $document->type instanceof BillingDocumentType
            ? $document->type
            : BillingDocumentType::from((string) $document->type);

        if (! in_array($type, [BillingDocumentType::Invoice, BillingDocumentType::SubscriptionInvoice, BillingDocumentType::CreditNote], true)) {
            return null;
        }

        $document->loadMissing('customer');
        $format = $document->customer?->e_invoice_format ?? 'none';

        if ($format === 'xrechnung') {
            return $this->store($document, BillingDocumentFile::KIND_XRECHNUNG, $this->xRechnungUblBuilder->build($document, $company), 'xrechnung.xml');
        }

        return $this->store($document, BillingDocumentFile::KIND_EN16931, $this->en16931XmlBuilder->build($document, $company), 'zugferd.xml');
    }

    private function store(BillingDocument $document, string $kind, string $xml, string $filename): BillingDocumentFile
    {
        $existing = BillingDocumentFile::query()
            ->where('document_id', $document->id)
            ->where('kind', $kind)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        $fileId = (string) Str::uuid7();
        $path = sprintf('%s/billing/%s/%s/%s', $document->company_id, $document->id, $fileId, $filename);
        $disk = 'invoices_archive';
        Storage::disk($disk)->put($path, $xml);

        $file = BillingDocumentFile::query()->create([
            'id' => $fileId,
            'document_id' => $document->id,
            'kind' => $kind,
            'disk' => $disk,
            'path' => $path,
            'mime_type' => 'application/xml',
            'size_bytes' => strlen($xml),
        ]);

        $document->update(['xml_media_id' => $file->id]);

        return $file;
    }
}
