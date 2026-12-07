<?php

namespace App\Mail;

use App\Domain\Billing\Pdf\RenderBillingDocument;
use App\Domain\Crm\Support\CustomerDisplayName;
use App\Models\BillingDocument;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BillingDocumentMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public BillingDocument $document,
        public string $pdfBytes,
        public string $downloadUrl,
    ) {}

    public function envelope(): Envelope
    {
        $label = app(RenderBillingDocument::class)->documentTitle($this->document);

        return new Envelope(
            subject: ($this->document->number ?? $label).' – '.config('app.name', 'WerkstattOS'),
        );
    }

    public function content(): Content
    {
        return new Content(
            text: 'mail.billing-document',
            with: [
                'document' => $this->document,
                'customerName' => $this->document->customer
                    ? CustomerDisplayName::for($this->document->customer)
                    : 'Kunde',
                'downloadUrl' => $this->downloadUrl,
            ],
        );
    }

    /** @return list<Attachment> */
    public function attachments(): array
    {
        $filename = ($this->document->number ?? 'beleg').'.pdf';

        return [
            Attachment::fromData(fn (): string => $this->pdfBytes, $filename)
                ->withMime('application/pdf'),
        ];
    }
}
