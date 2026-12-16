<?php

namespace App\Mail;

use App\Services\MailDeliveryService;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;

class UserAccountCreatedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $username,
        public string $plainPassword,
        public string $loginUrl,
        public string $recipientName,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your LOLC Insurance Portal Account');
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
            view: 'emails.user-account-created',
            with: [
                'username' => $this->username,
                'password' => $this->plainPassword,
                'loginUrl' => $this->loginUrl,
                'recipientName' => $this->recipientName,
            ],
        );
    }
}
