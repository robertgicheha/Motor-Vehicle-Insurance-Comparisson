<?php

namespace App\Console\Commands;

use App\Mail\PasswordExpiryNoticeMail;
use App\Models\ActivityLog;
use App\Models\User;
use App\Services\AuditService;
use App\Services\MailDeliveryService;
use App\Services\ProcessEmailService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class SendPasswordExpiryNotices extends Command
{
    protected $signature = 'passwords:send-expiry-notices {--days=7 : Also notify users whose password expires within this many days}';

    protected $description = 'Email users whose passwords have expired or are about to expire';

    public function handle(): int
    {
        $warningDays = max(0, (int) $this->option('days'));
        $sent = 0;
        $failed = 0;

        User::query()
            ->whereNotNull('password_changed_at')
            ->whereNotNull('email')
            ->chunkById(100, function ($users) use ($warningDays, &$sent, &$failed) {
                foreach ($users as $user) {
                    if ($user->passwordNeverExpires()) {
                        continue;
                    }

                    $expiresAt = $user->passwordExpiresAt();
                    if (! $expiresAt) {
                        continue;
                    }

                    $daysLeft = (int) now()->diffInDays($expiresAt, false);
                    if ($daysLeft > $warningDays) {
                        continue;
                    }

                    if (ActivityLog::where('user_id', $user->id)
                        ->where('action', 'password_expiry_email_sent')
                        ->whereDate('created_at', today())
                        ->exists()) {
                        continue;
                    }

                    try {
                        Mail::mailer(MailDeliveryService::broadcastMailerName())
                            ->to($user->email)
                            ->send(new PasswordExpiryNoticeMail(
                                username: $user->username,
                                loginUrl: route('login'),
                                resetUrl: route('password.reset'),
                                daysLeft: max(0, $daysLeft),
                                recipientName: $user->username,
                            ));
                        AuditService::activity(
                            'password_expiry_email_sent',
                            "Password expiry notice sent to {$user->username}",
                            'info',
                            $user->id
                        );
                        $sent++;
                    } catch (\Throwable $e) {
                        $failed++;
                        \Log::error('Failed to send password expiry notice: '.$e->getMessage(), ['user_id' => $user->id]);
                        AuditService::activity(
                            'password_expiry_email_failed',
                            "Failed to email password expiry notice for {$user->username}",
                            'error',
                            $user->id
                        );
                    }
                }
            });

        $this->info("Sent {$sent} password expiry notice(s).");

        if ($sent > 0 || $failed > 0) {
            ProcessEmailService::notifyAdmins(
                action: 'password_expiry_notices',
                subject: 'Password Expiry Reminders Processed',
                title: 'Password Expiry Reminders Processed',
                intro: 'The scheduled password expiry reminder process has run.',
                sections: [['heading' => 'Run Summary', 'rows' => ['Sent' => $sent, 'Failed' => $failed, 'Warning window (days)' => $warningDays]]],
            );
        }

        return self::SUCCESS;
    }
}
