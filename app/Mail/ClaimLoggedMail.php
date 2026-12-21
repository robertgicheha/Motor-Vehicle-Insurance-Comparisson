<?php

namespace App\Mail;

use App\Mail\Concerns\UsesEmailTemplate;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ClaimLoggedMail extends Mailable
{
    use Queueable, SerializesModels, UsesEmailTemplate;

    public const TEMPLATE_KEY = 'claim_underwriter_notification';

    public array $claim;

    public array $attachmentPaths;

    public array $customer;

    public function __construct(array $claim, array $attachmentPaths = [], array $customer = [])
    {
        $this->claim = $claim;
        $this->attachmentPaths = $attachmentPaths;
        $this->customer = $customer;
    }

    /**
     * Marks the claim notification as a high-importance message so mail
     * clients (Outlook, Gmail, Thunderbird) show it with a priority flag
     * instead of filtering it in with routine mail.
     */
    public function headers(): Headers
    {
        return new Headers(text: [
            'X-Priority' => '1 (Highest)',
            'X-MSMail-Priority' => 'High',
            'Importance' => 'High',
        ]);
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
        $template = $this->template(self::TEMPLATE_KEY);

        return new Envelope(
            subject: $this->envelopeSubject(
                $template,
                'New Claim Logged - '.($this->claim['registration_number'] ?? ($this->claim['claim_number'] ?? '')),
                $this->templateVariables()
            ),
        );
    }

    public function content(): Content
    {
        $template = $this->template(self::TEMPLATE_KEY);

        if ($template) {
            return $this->dynamicContent($template, $this->templateVariables());
        }

        return new Content(
            view: 'emails.claim-logged',
            with: [
                'claim' => $this->claim,
                'customer' => $this->customer,
            ],
        );
    }

    public function templateVariables(): array
    {
        $vehicle = trim(collect([
            $this->claim['vehicle_details']['make'] ?? null,
            $this->claim['vehicle_details']['model'] ?? null,
            $this->claim['vehicle_details']['year'] ?? null,
        ])->filter()->implode(' '));

        $incidentDate = $this->claim['incident_date'] ?? null;

        return [
            'claim_number' => $this->claim['claim_number'] ?? 'N/A',
            'registration_number' => $this->claim['registration_number'] ?? 'N/A',
            'vehicle' => $vehicle !== '' ? $vehicle : ($this->claim['registration_number'] ?? 'N/A'),
            'company_name' => $this->claim['company_name'] ?? 'Underwriter',
            'claim_type' => $this->claim['claim_type'] ?? 'N/A',
            'claim_type_other' => $this->claim['claim_type_other'] ?? '',
            'incident_date' => $incidentDate ? Carbon::parse($incidentDate)->format('d M Y') : 'N/A',
            'incident_description' => $this->claim['incident_description'] ?? 'N/A',
            'police_notified' => ! empty($this->claim['police_notified']) ? 'Yes' : 'No',
            'attachment_count' => $this->claim['attachment_count'] ?? 0,
            'customer_name' => $this->customer['name'] ?? 'Customer',
            'response_minutes' => (int) config('services.claims.response_minutes', 30),
            'view_url' => url('/'),
            'app_name' => config('app.name'),
        ];
    }

    /**
     * The template seeded for this mailable. Kept next to the mailable so the
     * seeder and the backfill migration share one definition.
     */
    public static function defaultTemplate(): array
    {
        return [
            'subject' => 'HIGH IMPORTANCE: New Claim Logged - {{ claim_number }} ({{ registration_number }})',
            'body' => '<div style="border:2px solid #dc2626;background:#fef2f2;border-radius:8px;padding:12px 16px;margin:0 0 18px;">'
                .'<strong style="color:#b91c1c;text-transform:uppercase;letter-spacing:.06em;font-size:12px;">High Importance &mdash; Action Required</strong>'
                .'<p style="margin:6px 0 0;color:#7f1d1d;font-size:12px;">This is a new motor insurance claim that requires your attention. Please acknowledge it within <strong>{{ response_minutes }} minutes</strong>.</p>'
                .'</div>'
                .'<h2>Dear {{ company_name }},</h2>'
                .'<p>A new motor insurance claim has been logged on the LOLC Motor Vehicle Insurance Portal. The claim details are provided below for your review and action.</p>'
                .'<table>'
                .'<tr><td><strong>Claim ID</strong></td><td>{{ claim_number }}</td></tr>'
                .'<tr><td><strong>Registration No</strong></td><td>{{ registration_number }}</td></tr>'
                .'<tr><td><strong>Vehicle</strong></td><td>{{ vehicle }}</td></tr>'
                .'<tr><td><strong>Type of Claim</strong></td><td>{{ claim_type }} {{ claim_type_other }}</td></tr>'
                .'<tr><td><strong>Incident Date</strong></td><td>{{ incident_date }}</td></tr>'
                .'<tr><td><strong>Police Notified</strong></td><td>{{ police_notified }}</td></tr>'
                .'</table>'
                .'<h2>Incident Description</h2>'
                .'<p>{{ incident_description }}</p>'
                .'<p>{{ attachment_count }} supporting document(s) are attached to this email for your review.</p>'
                .'<p><strong>Please acknowledge receipt of this claim and respond with your official claim number within {{ response_minutes }} minutes.</strong></p>'
                .'<p style="font-size:11px;color:#94a3b8">This notification was sent from the {{ app_name }}.</p>',
            'type' => 'admin',
        ];
    }
}
