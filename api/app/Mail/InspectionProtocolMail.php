<?php

namespace App\Mail;

use App\Domain\Crm\Support\CustomerDisplayName;
use App\Models\InspectionReport;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class InspectionProtocolMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public InspectionReport $report,
        public string $pdfBytes,
    ) {}

    public function envelope(): Envelope
    {
        $plate = $this->report->vehicle->plate ?? 'Fahrzeug';

        return new Envelope(
            subject: 'Ihr Annahmeprotokoll – '.$plate,
        );
    }

    public function content(): Content
    {
        return new Content(
            text: 'mail.inspection-protocol',
            with: [
                'report' => $this->report,
                'customerName' => $this->report->customer
                    ? CustomerDisplayName::for($this->report->customer)
                    : 'Kunde',
                'plate' => $this->report->vehicle->plate ?? '—',
            ],
        );
    }

    /** @return list<Attachment> */
    public function attachments(): array
    {
        return [
            Attachment::fromData(fn (): string => $this->pdfBytes, 'Annahmeprotokoll.pdf')
                ->withMime('application/pdf'),
        ];
    }
}
