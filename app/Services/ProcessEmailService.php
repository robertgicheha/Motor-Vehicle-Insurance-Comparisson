<?php

namespace App\Services;

use App\Mail\ProcessNotificationMail;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class ProcessEmailService
{
    public static function adminRecipients(): array
    {
        return User::query()
            ->whereHas('roles', fn ($query) => $query->whereIn('name', ['super-admin', 'admin']))
            ->pluck('email')
            ->filter(fn ($email) => is_string($email) && filter_var($email, FILTER_VALIDATE_EMAIL))
            ->unique()
            ->values()
            ->all();
    }

    public static function sendTo(
        string $recipient,
        string $action,
        string $subject,
        string $title,
        string $intro,
        array $sections = [],
        array $paragraphs = [],
        ?string $actionUrl = null,
        ?string $actionLabel = null,
        ?string $highlightLabel = null,
        ?string $highlightValue = null
    ): bool {
        try {
            Mail::mailer(MailDeliveryService::broadcastMailerName())
                ->to($recipient)
                ->send(new ProcessNotificationMail(
                    subjectLine: $subject,
                    title: $title,
                    intro: $intro,
                    sections: $sections,
                    paragraphs: $paragraphs,
                    actionUrl: $actionUrl,
                    actionLabel: $actionLabel,
                    highlightLabel: $highlightLabel,
                    highlightValue: $highlightValue,
                ));

            AuditService::activity($action.'_email_sent', "Email sent: {$title}");

            return true;
        } catch (Throwable $e) {
            Log::error("Failed to send {$action} email: ".$e->getMessage());
            AuditService::activity($action.'_email_failed', "Failed to send email: {$title}", 'error');

            return false;
        }
    }

    public static function notifyAdmins(
        string $action,
        string $subject,
        string $title,
        string $intro,
        array $sections = [],
        array $paragraphs = [],
        ?string $actionUrl = null,
        ?string $actionLabel = null,
        ?string $highlightLabel = null,
        ?string $highlightValue = null
    ): bool {
        $recipients = self::adminRecipients();

        if ($recipients === []) {
            AuditService::activity($action.'_admin_email_skipped', "No admin recipients configured for: {$title}", 'warning');

            return false;
        }

        try {
            Mail::mailer(MailDeliveryService::broadcastMailerName())
                ->to($recipients)
                ->send(new ProcessNotificationMail(
                    subjectLine: $subject,
                    title: $title,
                    intro: $intro,
                    sections: $sections,
                    paragraphs: $paragraphs,
                    actionUrl: $actionUrl,
                    actionLabel: $actionLabel,
                    highlightLabel: $highlightLabel,
                    highlightValue: $highlightValue,
                ));

            AuditService::activity($action.'_admin_email_sent', "Admin notification sent: {$title}");

            return true;
        } catch (Throwable $e) {
            Log::error("Failed to send {$action} admin email: ".$e->getMessage());
            AuditService::activity($action.'_admin_email_failed', "Failed admin notification: {$title}", 'error');

            return false;
        }
    }
}
