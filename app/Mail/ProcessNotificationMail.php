<?php

namespace App\Mail;

use App\Services\MailDeliveryService;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;

class ProcessNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $subjectLine,
        public string $title,
        public string $intro,
        public array $sections = [],
        public array $paragraphs = [],
        public ?string $actionUrl = null,
        public ?string $actionLabel = null,
        public ?string $highlightLabel = null,
        public ?string $highlightValue = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine);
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
            view: 'emails.process-notification',
            with: [
                'title' => $this->title,
                'intro' => $this->intro,
                'sections' => $this->sections,
                'paragraphs' => $this->paragraphs,
                'actionUrl' => $this->actionUrl,
                'actionLabel' => $this->actionLabel,
                'highlightLabel' => $this->highlightLabel,
                'highlightValue' => $this->highlightValue,
            ],
        );
    }
}
