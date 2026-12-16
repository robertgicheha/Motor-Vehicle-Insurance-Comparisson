<?php

namespace App\Mail;

use App\Services\MailDeliveryService;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;

class PasswordExpiryNoticeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $username,
        public string $loginUrl,
        public string $resetUrl,
        public int $daysLeft = 0,
        public ?string $recipientName = null,
    ) {}

    public function envelope(): Envelope
    {
        $subject = $this->daysLeft <= 0
            ? config('app.name').' - Your password has expired'
            : config('app.name').' - Your password expires soon';

        return new Envelope(subject: $subject);
    }

    public function headers(): Headers
    {
        return new Headers(text: [
            'X-PM-Message-Stream' => MailDeliveryService::broadcastStreamId(),
        ]);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.password-expiry-notice',
            with: [
                'username' => $this->username,
                'loginUrl' => $this->loginUrl,
                'resetUrl' => $this->resetUrl,
                'daysLeft' => $this->daysLeft,
                'recipientName' => $this->recipientName,
            ],
        );
    }
}
