<?php

namespace App\Domain\Billing\Actions;

use App\Domain\Billing\Exceptions\BillingDocumentException;
use App\Domain\Billing\Media\ArchiveBillingDocumentPdf;
use App\Domain\Billing\States\BillingDocumentStatus;
use App\Domain\Messaging\CommunicationLogger;
use App\Mail\BillingDocumentMail;
use App\Models\BillingDocument;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;

final class SendBillingDocument
{
    public function __construct(
        private readonly ArchiveBillingDocumentPdf $archiveBillingDocumentPdf,
        private readonly CommunicationLogger $communicationLogger,
    ) {}

    public function execute(BillingDocument $document, ?User $sender = null): BillingDocument
    {
        if ($document->isDraft()) {
            throw BillingDocumentException::notDraft('send');
        }

        return DB::transaction(function () use ($document, $sender): BillingDocument {
            $document->load(['customer', 'vehicle', 'items']);

            $pdfBytes = $this->archiveBillingDocumentPdf->read($document);
            $downloadUrl = URL::temporarySignedRoute(
                'billing-documents.download',
                now()->addDays(14),
                ['billingDocument' => $document->id],
            );

            $subject = ($document->number ?? 'Beleg').' – '.config('app.name', 'WerkstattOS');

            $this->communicationLogger->sendMailable(
                customer: $document->customer,
                mailable: new BillingDocumentMail(
                    document: $document,
                    pdfBytes: $pdfBytes,
                    downloadUrl: $downloadUrl,
                ),
                sender: $sender,
                subject: $subject,
                bodyPreview: 'Beleg als PDF im Anhang. Download-Link: '.$downloadUrl,
                relatedType: 'billing_document',
                relatedId: $document->id,
            );

            $document->update([
                'status' => BillingDocumentStatus::Sent,
                'sent_at' => now(),
            ]);

            return $document->fresh(['customer', 'vehicle', 'items', 'pdfFile']);
        });
    }
}
