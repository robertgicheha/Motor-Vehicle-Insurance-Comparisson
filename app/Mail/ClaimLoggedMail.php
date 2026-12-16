<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ClaimLoggedMail extends Mailable
{
    use Queueable, SerializesModels;

    public array $claim;

    public array $attachmentPaths;

    public array $customer;

    public function __construct(array $claim, array $attachmentPaths = [], array $customer = [])
    {
        $this->claim = $claim;
        $this->attachmentPaths = $attachmentPaths;
        $this->customer = $customer;
    }

    public function attachments(): array
    {
        return collect($this->attachmentPaths)
            ->filter(function ($path) {
                if (! file_exists($path) || filesize($path) === 0) {
                    Log::warning('Claim email attachment skipped (missing or empty): '.$path);

                    return false;
                }

                return true;
            })
            ->map(fn ($path) => Attachment::fromPath($path))
            ->values()
            ->all();
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'New Claim Logged - '.($this->claim['registration_number'] ?? ($this->claim['claim_number'] ?? '')),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.claim-logged',
            with: [
                'claim' => $this->claim,
                'customer' => $this->customer,
            ],
        );
    }
}
