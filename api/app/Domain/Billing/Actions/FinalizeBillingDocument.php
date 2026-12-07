<?php

namespace App\Domain\Billing\Actions;

use App\Domain\Billing\BillingSnapshotBuilder;
use App\Domain\Billing\BillingTotalsCalculator;
use App\Domain\Billing\DocumentNumberAllocator;
use App\Domain\Billing\EInvoice\ArchiveBillingDocumentEInvoice;
use App\Domain\Billing\EInvoice\EmbedZugferdInBillingPdf;
use App\Domain\Billing\Events\InvoiceFinalized;
use App\Domain\Billing\Events\QuoteSent;
use App\Domain\Billing\Exceptions\BillingDocumentException;
use App\Domain\Billing\IntegrityHashChain;
use App\Domain\Billing\Media\ArchiveBillingDocumentPdf;
use App\Domain\Billing\States\BillingDocumentStatus;
use App\Domain\Billing\States\BillingDocumentType;
use App\Models\BillingDocument;
use App\Models\BillingDocumentFile;
use App\Models\BillingDocumentItem;
use App\Models\Company;
use App\Models\User;
use App\Models\WorkOrderItem;
use Illuminate\Support\Facades\DB;

final class FinalizeBillingDocument
{
    public function __construct(
        private readonly DocumentNumberAllocator $numberAllocator,
        private readonly BillingTotalsCalculator $totalsCalculator,
        private readonly BillingSnapshotBuilder $snapshotBuilder,
        private readonly IntegrityHashChain $integrityHashChain,
        private readonly ArchiveBillingDocumentPdf $archiveBillingDocumentPdf,
        private readonly ArchiveBillingDocumentEInvoice $archiveBillingDocumentEInvoice,
        private readonly EmbedZugferdInBillingPdf $embedZugferdInBillingPdf,
    ) {}

    public function execute(Company $company, BillingDocument $document, ?User $finalizer = null): BillingDocument
    {
        if (! $document->isDraft()) {
            throw BillingDocumentException::alreadyFinalized();
        }

        return DB::transaction(function () use ($company, $document, $finalizer): BillingDocument {
            $document = BillingDocument::query()
                ->whereKey($document->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $document->isDraft()) {
                throw BillingDocumentException::alreadyFinalized();
            }

            $document->load(['items', 'customer', 'vehicle']);

            $billable = $document->items->reject(
                fn (BillingDocumentItem $item): bool => $item->type === WorkOrderItem::TYPE_TEXT,
            );

            if ($billable->isEmpty()) {
                throw BillingDocumentException::emptyItems();
            }

            if ($company->is_kleinunternehmer) {
                foreach ($document->items as $item) {
                    if ($item->type !== 'text') {
                        $item->update(['vat_rate' => 0]);
                    }
                }

                $document->load('items');
            }

            $type = $document->type instanceof BillingDocumentType
                ? $document->type
                : BillingDocumentType::from((string) $document->type);

            $number = $this->numberAllocator->next($company, $type);
            $previousHash = $this->integrityHashChain->previousHash($company);

            $footerText = $document->footer_text;
            if ($company->is_kleinunternehmer) {
                $hint = $this->snapshotBuilder->kleinunternehmerHint();
                $footerText = trim(($footerText ? $footerText."\n\n" : '').$hint);
            }

            $document->fill([
                'number' => $number,
                'status' => BillingDocumentStatus::Finalized,
                'customer_snapshot' => $this->snapshotBuilder->customerSnapshot($document->customer),
                'vehicle_snapshot' => $this->snapshotBuilder->vehicleSnapshot($document->vehicle),
                'issue_date' => $document->issue_date ?? now()->toDateString(),
                'totals' => $this->snapshotBuilder->buildTotals(
                    $this->totalsCalculator,
                    $document->items,
                    $company,
                ),
                'footer_text' => $footerText,
                'finalized_at' => now(),
                'finalized_by' => $finalizer?->id,
            ]);

            $document->integrity_hash = $this->integrityHashChain->compute($document, $previousHash);

            $pdfFile = $this->archiveBillingDocumentPdf->archive($document, $company);
            $document->pdf_media_id = $pdfFile->id;
            $eInvoiceFile = $this->archiveBillingDocumentEInvoice->archiveIfEnabled($company, $document);

            if (
                $eInvoiceFile !== null
                && $eInvoiceFile->kind === BillingDocumentFile::KIND_EN16931
                && in_array($document->customer->e_invoice_format ?? 'none', ['en16931', 'zugferd'], true)
            ) {
                $this->embedZugferdInBillingPdf->execute($pdfFile, $eInvoiceFile);
            }

            $document->save();

            match ($type) {
                BillingDocumentType::Quote => QuoteSent::dispatch($document),
                BillingDocumentType::Invoice, BillingDocumentType::SubscriptionInvoice => InvoiceFinalized::dispatch($document),
                default => null,
            };

            return $document->fresh(['items', 'customer', 'vehicle', 'workOrder', 'finalizer']);
        });
    }
}
