<?php

namespace App\Console\Commands;

use App\Models\Sticker;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;
use Webklex\IMAP\Facades\Client;

class CheckStickerReplies extends Command
{
    protected $signature = 'stickers:check-replies';

    protected $description = 'Flag sticker requests whose underwriter has replied by email';

    // Matches "Sticker Request - STK-PDS03/SA", including RE: / FW: prefixes
    private const SUBJECT_PATTERN = '~Sticker Request\s*[-–—]\s*(STK-[A-Z0-9]+/[A-Z0-9]+)~iu';

    public function handle(): int
    {
        if (! class_exists(Client::class)) {
            $this->error('The IMAP package is not installed. Run: composer require webklex/laravel-imap');

            return self::FAILURE;
        }

        $client = Client::account('default');

        try {
            $client->connect();

            $messages = $client->getFolder('INBOX')->query()
                ->since(now()->subDays(14))
                ->leaveUnread() // the user still sees it as a new email
                ->get();

            foreach ($messages as $message) {
                if (! preg_match(self::SUBJECT_PATTERN, (string) $message->getSubject(), $m)) {
                    continue;
                }

                $reference = strtoupper($m[1]);

                $matches = Sticker::with('company')
                    ->where('sticker_number', $reference)
                    ->whereIn('status', ['processing', 'issued'])
                    ->get();

                // Two open requests with one reference: do not guess
                if ($matches->count() > 1) {
                    Log::warning("Sticker reply not matched, duplicate reference: {$reference}");

                    continue;
                }

                $request = $matches->first();

                if (! $request || $request->reply_received_at) {
                    continue;
                }

                // Ignores your own sent copies and other senders
                $from = (string) $message->getFrom()->first()?->mail;
                $allowedSenders = array_filter([
                    $request->underwriter_email,
                    $request->company?->underwriter_email,
                    $request->company?->claims_email,
                ]);
                $allowedSenders = array_map(fn ($address) => strtolower((string) $address), $allowedSenders);

                if (! $from || ! in_array(strtolower($from), $allowedSenders, true)) {
                    continue;
                }

                // The sticker document must be attached
                if (! $message->hasAttachments()) {
                    continue;
                }

                $sentAt = $message->getDate()->toDate()->setTimezone(config('app.timezone'));

                // Skip an older reply left over from an earlier request
                if ($request->created_at && $sentAt->lt($request->created_at)) {
                    continue;
                }

                $request->forceFill(['reply_received_at' => $sentAt])->save();

                $this->info("Reply received for {$reference}");
            }
        } catch (Throwable $e) {
            Log::error('Sticker reply check failed: '.$e->getMessage());
            $this->error('Sticker reply check failed: '.$e->getMessage());

            return self::FAILURE;
        } finally {
            $client->disconnect();
        }

        return self::SUCCESS;
    }
}
