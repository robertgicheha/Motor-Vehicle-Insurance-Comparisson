<?php

namespace App\Console\Commands;

use App\Mail\CertificateIssuedMail;
use App\Mail\ClaimLoggedMail;
use App\Mail\PasswordChangedMail;
use App\Mail\PasswordExpiryNoticeMail;
use App\Mail\ProcessNotificationMail;
use App\Mail\QuotationCreatedAdminMail;
use App\Mail\QuotationMail;
use App\Mail\UserAccountCreatedMail;
use App\Models\Company;
use App\Models\Quotation;
use App\Models\Sticker;
use App\Models\User;
use App\Services\MailDeliveryService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SimulateEmails extends Command
{
    protected $signature = 'emails:simulate {email : Recipient inbox for the simulation}';

    protected $description = 'Send one copy of every system email to a single inbox for layout testing';

    public function handle(): int
    {
        $email = (string) $this->argument('email');
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('A valid recipient email is required.');

            return self::FAILURE;
        }

        // Never CC the live MIC address while simulating.
        config(['services.sticker.mic_cc_email' => null]);

        $broadcast = MailDeliveryService::broadcastMailerName();
        $transactional = MailDeliveryService::mailerName();
        $admin = User::query()->orderBy('id')->first();
        $quotation = Quotation::query()->with(['company', 'user'])->latest()->first();
        $sticker = Sticker::query()->with(['company', 'quotation.company'])->latest()->first();

        if (! $admin || ! $quotation) {
            $this->error('Simulation needs at least one user and one quotation in the database.');

            return self::FAILURE;
        }

        $sent = 0;
        $failed = 0;
        $send = function (string $label, string $mailer, $mailable) use ($email, &$sent, &$failed) {
            try {
                Mail::mailer($mailer)->to($email)->send($mailable);
                $sent++;
                $this->line("Sent: {$label}");
            } catch (Throwable $e) {
                $failed++;
                $this->error("Failed: {$label} — {$e->getMessage()}");
            }
        };

        $send('User Credentials', $broadcast, new UserAccountCreatedMail(
            username: 'demo.user',
            plainPassword: 'DemoPass#1234',
            loginUrl: route('login'),
            recipientName: 'Demo User',
        ));

        $send('New User Created (admin)', $broadcast, new ProcessNotificationMail(
            subjectLine: 'A New User Created',
            title: 'A New User Created',
            intro: 'A new user account was created on the portal.',
            sections: [['heading' => 'Account', 'rows' => ['Username' => 'demo.user', 'Role' => 'User']]],
            actionUrl: route('admin.users.index'),
            actionLabel: 'View Users',
        ));

        $send('Password Changed', $broadcast, new PasswordChangedMail(
            username: 'demo.user',
            loginUrl: route('login'),
            eventLabel: 'Your password was changed',
            recipientName: 'Demo User',
        ));

        $send('Password Reset', $broadcast, new PasswordChangedMail(
            username: 'demo.user',
            loginUrl: route('login'),
            eventLabel: 'Your password was reset',
            newPassword: 'ResetPass#1234',
            recipientName: 'Demo User',
        ));

        $send('Password Expiry Reminder', $broadcast, new PasswordExpiryNoticeMail(
            username: 'demo.user',
            loginUrl: route('login'),
            resetUrl: route('password.reset'),
            daysLeft: 3,
            recipientName: 'Demo User',
        ));

        $send('Password Process (admin)', $broadcast, new ProcessNotificationMail(
            subjectLine: 'Password Process Completed',
            title: 'Password Process Completed',
            intro: 'A password lifecycle email process has completed.',
            sections: [['heading' => 'Summary', 'rows' => ['Process' => 'Password reset / change / expiry', 'Status' => 'Completed']]],
        ));

        $send('Quotation Generated', $transactional, new QuotationMail($quotation));
        $send('Quotation Generated (admin)', $transactional, new QuotationCreatedAdminMail($quotation, $admin));

        if ($sticker) {
            $send('Sticker Request to Underwriter', $transactional, new CertificateIssuedMail(
                sticker: $sticker,
                kycAttachments: [],
                ccAddress: null,
                fromAddress: null,
                fromName: null,
                toOverride: $email,
            ));
        } else {
            $this->warn('Skipped sticker emails: no sticker found.');
        }

        $send('Sticker Request Completed', $broadcast, new ProcessNotificationMail(
            subjectLine: 'Sticker Request Completed - SIM-0001',
            title: 'Sticker Request Completed',
            intro: 'A sticker request has been marked completed in the system.',
            sections: [['heading' => 'Request Details', 'rows' => [
                'Sticker Number' => $sticker?->sticker_number ?? 'SIM-0001',
                'Underwriter' => $sticker?->company?->name ?? 'Demo Underwriter',
                'Status' => 'Completed',
            ]]],
        ));

        $send('Sticker Request Completed (admin)', $broadcast, new ProcessNotificationMail(
            subjectLine: 'Sticker Request Completed (Admin) - SIM-0001',
            title: 'Sticker Request Completed',
            intro: 'Administrator copy: a sticker request was marked completed.',
            sections: [['heading' => 'Request Details', 'rows' => [
                'Sticker Number' => $sticker?->sticker_number ?? 'SIM-0001',
                'Underwriter' => $sticker?->company?->name ?? 'Demo Underwriter',
            ]]],
        ));

        $company = Company::query()->first();
        $send('New Claim Logged', $transactional, new ClaimLoggedMail([
            'claim_number' => 'CLM-SIM-0001',
            'company_name' => $company?->name ?? 'Demo Underwriter',
            'claim_type' => 'Accident',
            'claim_type_other' => null,
            'registration_number' => 'KDH 724V',
            'vehicle_details' => [
                'make' => 'Toyota',
                'model' => 'Corolla',
                'year' => 2020,
                'chassis_number' => 'SIMCHASSIS123',
                'engine_number' => 'SIMENGINE123',
                'valuation' => 800000,
            ],
            'incident_date' => now()->toDateString(),
            'police_notified' => true,
            'incident_description' => 'Simulated incident description for layout testing.',
            'attachment_count' => 0,
        ], [], [
            'name' => 'Demo Customer',
            'email' => $email,
            'phone' => '0700 000 000',
        ]));

        $this->newLine();
        $this->info("Simulation complete: {$sent} sent, {$failed} failed.");

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
