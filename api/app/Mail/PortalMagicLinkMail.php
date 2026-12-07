<?php

namespace App\Mail;

use App\Models\Company;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

final class PortalMagicLinkMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Company $company,
        public readonly string $url,
        public readonly string $purpose,
    ) {}

    public function envelope(): Envelope
    {
        $subject = $this->purpose === 'invite'
            ? 'Einladung zum Kundenportal — '.$this->company->name
            : 'Anmeldung Kundenportal — '.$this->company->name;

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(
            text: 'mail.portal-magic-link',
            with: [
                'companyName' => $this->company->name,
                'url' => $this->url,
                'purpose' => $this->purpose,
            ],
        );
    }
}
