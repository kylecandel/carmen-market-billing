<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TenantNotice extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $tenantName,
        public string $title,
        public string $body,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: "{$this->title} — Carmen Public Market");
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.tenant-notice',
            // FRONTEND_URL from .env: the tenant portal's address
            with: ['portalUrl' => rtrim((string) config('services.paymongo.return_url'), '/') . '/'],
        );
    }
}