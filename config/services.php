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

    // MikroTik: set MIKROTIK_FAKE=true to use the in-memory fake driver (demo/UI testing
    // without a real router). See App\Services\FakeRouterOsService.
    'mikrotik' => [
        'fake' => env('MIKROTIK_FAKE', false),
    ],

    // Platform-level key securing the public cron endpoint /api/check-expiry.
    // Set in .env by the hosting operator (super admin) — NOT a per-tenant setting.
    'billing' => [
        'cron_key' => env('BILLING_CRON_KEY'),
    ],

];
