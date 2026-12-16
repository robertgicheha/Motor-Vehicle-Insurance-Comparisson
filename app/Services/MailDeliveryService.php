<?php

namespace App\Services;

use App\Models\EmailSetting;
use Illuminate\Support\Facades\Config;

class MailDeliveryService
{
    public const ENV_TEST = 'test';

    public const ENV_LIVE = 'live';

    public static function currentEnvironment(): string
    {
        $env = EmailSetting::where('key', 'mail_environment')->value('value');

        return $env === self::ENV_TEST ? self::ENV_TEST : self::ENV_LIVE;
    }

    public static function isTest(): bool
    {
        return self::currentEnvironment() === self::ENV_TEST;
    }

    public static function mailerName(): string
    {
        if (self::isTest()) {
            self::applyTestMailer();

            return 'test_smtp';
        }

        if (self::mailProvider() === 'lolc') {
            self::applyLiveMailer();

            return 'lolc';
        }

        return (string) config('mail.base_default', 'log');
    }

    public static function mailProvider(): string
    {
        return (string) self::setting('mail_provider', config('mail.provider', 'default'));
    }

    public static function applyLiveMailer(): void
    {
        $defaults = config('mail.mailers.lolc', []);
        $encryption = self::setting('lolc_mail_encryption', $defaults['encryption'] ?? null);

        Config::set('mail.mailers.lolc', array_merge($defaults, [
            'transport' => 'smtp',
            'scheme' => match (strtolower((string) $encryption)) {
                'tls' => 'smtp',
                'ssl' => 'smtps',
                default => $defaults['scheme'] ?? null,
            },
            'encryption' => $encryption ?: null,
            'url' => $defaults['url'] ?? null,
            'host' => self::setting('lolc_mail_host', $defaults['host'] ?? null),
            'port' => (int) self::setting('lolc_mail_port', $defaults['port'] ?? 587),
            'username' => self::setting('lolc_mail_username', $defaults['username'] ?? null),
            'password' => self::setting('lolc_mail_password', $defaults['password'] ?? null),
            'timeout' => null,
            'local_domain' => $defaults['local_domain'] ?? parse_url((string) config('app.url', 'http://localhost'), PHP_URL_HOST),
            'from' => [
                'address' => self::setting('lolc_mail_from_address', $defaults['from']['address'] ?? config('mail.from.address')),
                'name' => self::setting('lolc_mail_from_name', $defaults['from']['name'] ?? config('mail.from.name')),
            ],
        ]));
    }

    public static function broadcastMailerName(): string
    {
        $defaults = config('mail.mailers.postmark_broadcast', []);

        Config::set('mail.mailers.postmark_broadcast', array_merge($defaults, [
            'transport' => 'smtp',
            'scheme' => match (strtolower((string) self::setting('postmark_broadcast_encryption', $defaults['encryption'] ?? 'tls'))) {
                'tls' => 'smtp',
                'ssl' => 'smtps',
                default => self::setting('postmark_broadcast_scheme', $defaults['scheme'] ?? null),
            },
            'host' => self::setting('postmark_broadcast_host', $defaults['host'] ?? 'smtp-broadcasts.postmarkapp.com'),
            'port' => (int) self::setting('postmark_broadcast_port', $defaults['port'] ?? 587),
            'encryption' => self::setting('postmark_broadcast_encryption', $defaults['encryption'] ?? 'tls'),
            'username' => self::setting('postmark_broadcast_username', $defaults['username'] ?? null),
            'password' => self::setting('postmark_broadcast_password', $defaults['password'] ?? null),
            'timeout' => null,
            'local_domain' => $defaults['local_domain'] ?? parse_url((string) config('app.url', 'http://localhost'), PHP_URL_HOST),
            'from' => [
                'address' => self::setting('postmark_broadcast_from_address', $defaults['from']['address'] ?? config('mail.from.address')),
                'name' => self::setting('postmark_broadcast_from_name', $defaults['from']['name'] ?? config('mail.from.name')),
            ],
        ]));

        return 'postmark_broadcast';
    }

    public static function broadcastStreamId(): string
    {
        return (string) self::setting('postmark_broadcast_message_stream_id', config('mail.mailers.postmark_broadcast.stream_id', 'broadcast'));
    }

    public static function applyTestMailer(): void
    {
        $defaults = config('mail.mailers.test_smtp', []);

        Config::set('mail.mailers.test_smtp', array_merge($defaults, [
            'transport' => 'smtp',
            'scheme' => match (strtolower((string) self::setting('test_mail_encryption', $defaults['encryption'] ?? 'tls'))) {
                'tls' => 'smtp',
                'ssl' => 'smtps',
                default => self::setting('test_mail_scheme', $defaults['scheme'] ?? null),
            },
            'encryption' => self::setting('test_mail_encryption', $defaults['encryption'] ?? 'tls'),
            'host' => self::setting('test_mail_host', $defaults['host'] ?? 'smtp.postmarkapp.com'),
            'port' => (int) self::setting('test_mail_port', $defaults['port'] ?? 587),
            'username' => self::setting('test_mail_username', $defaults['username'] ?? null),
            'password' => self::setting('test_mail_password', $defaults['password'] ?? null),
            'timeout' => null,
            'local_domain' => $defaults['local_domain'] ?? parse_url((string) config('app.url', 'http://localhost'), PHP_URL_HOST),
            'from' => [
                'address' => self::setting('test_mail_from_address', $defaults['from']['address'] ?? config('mail.from.address')),
                'name' => self::setting('test_mail_from_name', $defaults['from']['name'] ?? config('mail.from.name')),
            ],
        ]));
    }

    public static function setting(string $key, $default = null)
    {
        $value = EmailSetting::where('key', $key)->value('value');

        return ($value === null || $value === '') ? $default : $value;
    }

    public static function testSettings(): array
    {
        $defaults = config('mail.mailers.test_smtp', []);

        return [
            'environment' => self::currentEnvironment(),
            'host' => self::setting('test_mail_host', $defaults['host'] ?? 'smtp.postmarkapp.com'),
            'port' => self::setting('test_mail_port', $defaults['port'] ?? 587),
            'username' => self::setting('test_mail_username', $defaults['username'] ?? ''),
            'password' => self::setting('test_mail_password', $defaults['password'] ?? ''),
            'encryption' => self::setting('test_mail_encryption', $defaults['encryption'] ?? 'tls'),
            'from_address' => self::setting('test_mail_from_address', $defaults['from']['address'] ?? config('mail.from.address')),
            'from_name' => self::setting('test_mail_from_name', $defaults['from']['name'] ?? config('mail.from.name')),
            'cc_address' => self::setting('test_mail_cc_address', ''),
            'kyc_cc_address' => self::setting('test_mail_kyc_cc_address', ''),
        ];
    }
}
