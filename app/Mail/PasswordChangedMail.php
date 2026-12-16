<?php

namespace App\Mail;

use App\Services\MailDeliveryService;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;

class PasswordChangedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $username,
        public string $loginUrl,
        public string $eventLabel = 'Password changed',
        public ?string $newPassword = null,
        public ?string $recipientName = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: config('app.name').' - '.$this->eventLabel);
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
            view: 'emails.password-changed',
            with: [
                'username' => $this->username,
                'loginUrl' => $this->loginUrl,
                'eventLabel' => $this->eventLabel,
                'newPassword' => $this->newPassword,
                'recipientName' => $this->recipientName,
            ],
        );
    }
}
