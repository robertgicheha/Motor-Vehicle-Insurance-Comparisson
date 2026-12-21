<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'openweather' => [
        'key' => env('OPENWEATHER_API_KEY'),
    ],

    'recaptcha' => [
        'site_key' => env('RECAPTCHA_SITE_KEY'),
        'secret_key' => env('RECAPTCHA_SECRET_KEY'),
    ],

    'eset' => [
        // ESET Server Security for Linux scanner binary (odscan) on the same
        // host as the portal. Files are scanned locally on upload.
        'enabled' => (bool) env('ESET_SCAN_ENABLED', true),
        'binary' => env('ESET_SCANNER_BINARY', '/opt/eset/efs/bin/odscan'),
        'timeout' => (int) env('ESET_SCAN_TIMEOUT', 60),
    ],

    'ai_document' => [
        'api_key' => env('AI_DOCUMENT_API_KEY', ''),
        'endpoint' => env('AI_DOCUMENT_ENDPOINT', 'https://api.openai.com/v1/chat/completions'),
    ],

    'sticker' => [
        'turnaround_minutes' => (int) env('STICKER_TURNAROUND_MINUTES', 120),
        'mic_cc_email' => env('MIC_CC_EMAIL', config('mail.from.address')),
    ],

    'claims' => [
        // The acknowledgement window shown as the countdown clock after a
        // claim has been emailed to the underwriter.
        'response_minutes' => (int) env('CLAIM_RESPONSE_MINUTES', 30),
    ],

    'hakki' => [
        // Hakki is opened inside the portal (dashboard widget) via this URL.
        'url' => env('HAKKI_URL', 'https://hakki.co.ke/'),
    ],

    'mailtrap' => [
        'api_token' => env('MAILTRAP_API_TOKEN', ''),
    ],

];
