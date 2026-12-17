<?php

namespace App\Mail;

use App\Models\Sticker;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class CertificateIssuedMail extends Mailable
{
    use Queueable, SerializesModels;

    public Sticker $sticker;

    public array $kycAttachments;

    public ?string $ccAddress;

    public ?string $fromAddress;

    public ?string $fromName;

    public ?string $toOverride;

    public array $customer;

    public function __construct(
        Sticker $sticker,
        array $kycAttachments = [],
        ?string $ccAddress = null,
        ?string $fromAddress = null,
        ?string $fromName = null,
        ?string $toOverride = null,
        array $customer = []
    ) {
        $this->sticker = $sticker;
        $this->kycAttachments = $kycAttachments;
        $this->ccAddress = $ccAddress;
        $this->fromAddress = $fromAddress;
        $this->fromName = $fromName;
        $this->toOverride = $toOverride;
        $this->customer = $customer;
    }

    public function envelope(): Envelope
    {
        $ccAddresses = array_values(array_unique(array_filter([
            $this->ccAddress,
            config('services.sticker.mic_cc_email'),
        ])));

        return new Envelope(
            subject: 'Sticker Request - '.$this->sticker->sticker_number,
            from: $this->fromAddress ? new Address($this->fromAddress, $this->fromName ?: config('mail.from.name')) : null,
            to: ($this->toOverride ?: $this->sticker->underwriter_email) ? [($this->toOverride ?: $this->sticker->underwriter_email)] : [],
            cc: $ccAddresses,
        );
    }

    public function content(): Content
    {
        $quotation = $this->sticker->quotation;
        $breakdown = $this->sticker->breakdown ?: ($quotation?->breakdown ?: []);
        $isCorporate = $this->sticker->client_type === 'corporate';

        return new Content(
            view: 'emails.certificate-issued',
            with: [
                'sticker' => $this->sticker,
                'quotation' => $quotation,
                'customer' => $this->customer,
                'sticker_number' => $this->sticker->sticker_number,
                'underwriter_name' => $this->sticker->company?->underwriter_name ?: 'Underwriter',
                'client_type' => $isCorporate ? 'corporate' : 'individual',
                'client_type_label' => $isCorporate ? 'Corporate' : 'Individual',
                'company' => $this->sticker->company?->name ?? 'N/A',
                'vehicle' => trim(($this->sticker->car_make ?? '').' '.($this->sticker->car_model ?? '')),
                'make' => $this->sticker->car_make ?: 'N/A',
                'model' => $this->sticker->car_model ?: 'N/A',
                'registration' => $this->sticker->vehicle_registration ?? 'N/A',
                'chassis_number' => $this->sticker->chassis_number ?: ($quotation?->resolved_chassis_number ?: 'N/A'),
                'engine_number' => $this->sticker->engine_number ?: 'N/A',
                'year' => $this->sticker->car_year,
                'valuation' => number_format((float) $this->sticker->car_valuation, 2),
                'premium' => number_format((float) $this->sticker->premium, 2),
                'cover_type' => $this->sticker->cover_type,
                'status' => ucfirst($this->sticker->status),
                'breakdown' => $breakdown,
                'issued_at' => $this->sticker->generated_at?->format('d M Y H:i') ?? now()->format('d M Y H:i'),
                'underwriter_email' => $this->sticker->underwriter_email,
                'admin_notes' => $this->sticker->admin_notes,
                'quotation_number' => $quotation?->quotation_number ?? 'N/A',
                'app_name' => config('app.name'),
            ],
        );
    }

    public function attachments(): array
    {
        $attachments = [];

        if ($quotation = $this->sticker->quotation) {
            $quotation->loadMissing(['user', 'company']);
            $quotationPdf = Pdf::loadView('pdf.quotation', ['quotation' => $quotation]);
            $attachments[] = Attachment::fromData(
                fn () => $quotationPdf->output(),
                'quotation-'.str_replace(['/', '\\'], '-', $quotation->quotation_number).'.pdf'
            )->withMime('application/pdf');
        }

        foreach ($this->kycAttachments as $attachment) {
            $data = $attachment['data'] ?? '';
            if ($data === '') {
                Log::warning('Sticker email KYC attachment skipped (empty payload): '.($attachment['name'] ?? 'unknown'));

                continue;
            }

            $attachments[] = Attachment::fromData(fn () => $data, $attachment['name'] ?? 'kyc-document')
                ->withMime($attachment['mime'] ?? 'application/octet-stream');
        }

        return $attachments;
    }
}
