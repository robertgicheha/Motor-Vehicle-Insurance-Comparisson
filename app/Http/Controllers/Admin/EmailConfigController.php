<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmailSetting;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

/**
 * Superadmin-only manager for the mail server credentials.
 *
 * Values are stored in the email_settings database table so they can be
 * changed on platforms where the .env file is read-only. Environment values
 * remain as fallbacks only.
 *
 * Two delivery providers are supported:
 *   - "default": the standard MAIL_* transport (Postmark, SES, etc.)
 *   - "lolc":    LOLC's own SMTP server, configured through the separate
 *                LOLC_MAIL_* credentials, so mail is sent from their server.
 */
class EmailConfigController extends Controller
{
    /**
     * The default-provider environment keys, mapped to their form field names.
     */
    protected array $keys = [
        'mailer' => 'MAIL_MAILER',
        'host' => 'MAIL_HOST',
        'port' => 'MAIL_PORT',
        'username' => 'MAIL_USERNAME',
        'password' => 'MAIL_PASSWORD',
        'encryption' => 'MAIL_ENCRYPTION',
        'from_address' => 'MAIL_FROM_ADDRESS',
        'from_name' => 'MAIL_FROM_NAME',
    ];

    /**
     * The Custom SMTP (LOLC) environment keys, mapped to their form field names.
     */
    protected array $lolcKeys = [
        'lolc_host' => 'LOLC_MAIL_HOST',
        'lolc_port' => 'LOLC_MAIL_PORT',
        'lolc_username' => 'LOLC_MAIL_USERNAME',
        'lolc_password' => 'LOLC_MAIL_PASSWORD',
        'lolc_encryption' => 'LOLC_MAIL_ENCRYPTION',
        'lolc_from_address' => 'LOLC_MAIL_FROM_ADDRESS',
        'lolc_from_name' => 'LOLC_MAIL_FROM_NAME',
    ];

    protected array $dbKeys = [
        'mail_provider' => 'mail_provider',
        'lolc_host' => 'lolc_mail_host',
        'lolc_port' => 'lolc_mail_port',
        'lolc_username' => 'lolc_mail_username',
        'lolc_password' => 'lolc_mail_password',
        'lolc_encryption' => 'lolc_mail_encryption',
        'lolc_from_address' => 'lolc_mail_from_address',
        'lolc_from_name' => 'lolc_mail_from_name',
    ];

    public function index()
    {
        $stored = EmailSetting::whereIn('key', array_values($this->dbKeys))->pluck('value', 'key');

        $config = [
            'provider' => $stored->get('mail_provider') ?: config('mail.provider', 'default'),
            'mailer' => config('mail.base_default', 'log'),
            'host' => config('mail.mailers.smtp.host'),
            'port' => config('mail.mailers.smtp.port'),
            'username' => config('mail.mailers.smtp.username'),
            'password' => config('mail.mailers.smtp.password'),
            'encryption' => config('mail.mailers.smtp.encryption') ?: null,
            'from_address' => config('mail.from.address'),
            'from_name' => config('mail.from.name'),
        ];

        $lolc = [
            'host' => $stored->get('lolc_mail_host') ?: config('mail.mailers.lolc.host'),
            'port' => $stored->get('lolc_mail_port') ?: config('mail.mailers.lolc.port'),
            'username' => $stored->get('lolc_mail_username') ?: config('mail.mailers.lolc.username'),
            'password' => $stored->get('lolc_mail_password') ?: config('mail.mailers.lolc.password'),
            'encryption' => $stored->get('lolc_mail_encryption') ?: (config('mail.mailers.lolc.encryption') ?: null),
            'from_address' => $stored->get('lolc_mail_from_address') ?: config('mail.mailers.lolc.from.address'),
            'from_name' => $stored->get('lolc_mail_from_name') ?: config('mail.mailers.lolc.from.name'),
        ];

        return view('admin.email-config.index', compact('config', 'lolc'));
    }

    public function update(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'provider' => 'nullable|in:default,lolc',
            'lolc_host' => 'required|string|max:255',
            'lolc_port' => 'required|integer|min:1|max:65535',
            'lolc_username' => 'nullable|string|max:255',
            'lolc_password' => 'nullable|string|max:255',
            'lolc_encryption' => 'nullable|in:tls,ssl,',
            'lolc_from_address' => 'nullable|email|max:255',
            'lolc_from_name' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput($request->except(['password', 'lolc_password']));
        }

        $values = $validator->validated();

        EmailSetting::updateOrCreate(
            ['key' => $this->dbKeys['mail_provider']],
            ['value' => $values['provider'] ?? 'lolc', 'type' => 'admin']
        );

        foreach (['lolc_host', 'lolc_port', 'lolc_username', 'lolc_encryption', 'lolc_from_address', 'lolc_from_name'] as $field) {
            EmailSetting::updateOrCreate(
                ['key' => $this->dbKeys[$field]],
                ['value' => $values[$field] ?? '', 'type' => 'admin']
            );
        }

        if ($request->filled('lolc_password')) {
            EmailSetting::updateOrCreate(
                ['key' => $this->dbKeys['lolc_password']],
                ['value' => $values['lolc_password'], 'type' => 'admin']
            );
        }

        AuditService::activity('mail_settings_updated', 'Mail settings updated in email settings by '.auth()->user()->username);

        return back()->with('success', 'Mail settings saved. Outgoing mail will use them immediately.');
    }

    public function encrypt()
    {
        $envPath = base_path('.env');

        if (! file_exists($envPath)) {
            return back()->with('error', 'No .env file found to encrypt.');
        }

        $key = config('app.key');

        if (! $key) {
            return back()->with('error', 'APP_KEY is not set, so the environment cannot be encrypted.');
        }

        try {
            // Pass the application key explicitly: without --key, a
            // non-interactive env:encrypt call silently generates a throwaway
            // random key that is never persisted, making the encrypted file
            // impossible to decrypt later.
            Artisan::call('env:encrypt', ['--key' => $key, '--force' => true]);
        } catch (\Throwable $e) {
            Log::error('env:encrypt failed: '.$e->getMessage());

            return back()->with('error', 'Failed to encrypt the environment file: '.$e->getMessage());
        }

        if (! file_exists(base_path('.env.encrypted'))) {
            return back()->with('error', 'Encryption did not produce a .env.encrypted file. Check that APP_KEY is set.');
        }

        AuditService::activity('env_encrypted', 'Environment file encrypted by '.auth()->user()->username);

        return back()->with('success', 'Environment file encrypted to .env.encrypted. Keep that file safe and out of version control.');
    }

    /**
     * Write (or replace) a single key in the .env file, preserving the rest of
     * the file exactly. Values containing spaces or special characters are
     * wrapped in double quotes, as Laravel's dotenv parser expects.
     */
    protected function setEnvValue(string $key, string $value): void
    {
        $path = base_path('.env');
        $contents = file_get_contents($path);

        if ($contents === false) {
            throw new \RuntimeException('Unable to read .env');
        }

        $value = (string) $value;

        if ($value === '') {
            $line = $key.'=';
        } elseif (preg_match('/[\s#"\'=>]/', $value)) {
            $escaped = str_replace(['\\', '"'], ['\\\\', '\\"'], $value);
            $line = $key.'="'.$escaped.'"';
        } else {
            $line = $key.'='.$value;
        }

        $pattern = '/^'.preg_quote($key, '/').'=.*$/m';

        if (preg_match($pattern, $contents)) {
            $contents = preg_replace($pattern, str_replace(['\\', '$'], ['\\\\', '\\$'], $line), $contents, 1);
        } else {
            $contents = rtrim($contents, "\r\n").PHP_EOL.$line.PHP_EOL;
        }

        if (file_put_contents($path, $contents) === false) {
            throw new \RuntimeException('Unable to write .env');
        }
    }
}
