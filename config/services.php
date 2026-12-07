<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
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

    // Optional short versions of tenant messages written by Claude (App\Services\ClaudeSummaries).
    // The key is passed to the client from here, because the server caches its config and
    // never reads .env at run time.
    'anthropic' => [
        'key' => env('ANTHROPIC_API_KEY'),
        'model' => env('ANTHROPIC_MODEL', 'claude-opus-5-5'),
        'effort' => env('ANTHROPIC_EFFORT', 'medium'),
        'timeout' => (float) env('ANTHROPIC_TIMEOUT', 40),
    ],

    // Optional text message alerts to staff. SMS_PROVIDER: twilio sends real texts, log only
    // writes them to storage/logs (for trying things out), empty = switched off.
    'sms' => [
        'provider' => env('SMS_PROVIDER'),
        'from' => env('SMS_FROM'),                              // +447700900123, or an approved sender name
        'price_pence' => (int) env('SMS_PRICE_PENCE', 5),       // per text, for the estimate in Settings
    ],

    // An API key (SK...) and its secret are safer than the account's auth token: they can be
    // cancelled on their own without changing anything else.
    'twilio' => [
        'sid' => env('TWILIO_ACCOUNT_SID'),
        'key' => env('TWILIO_API_KEY_SID'),
        'secret' => env('TWILIO_API_KEY_SECRET'),
        'token' => env('TWILIO_AUTH_TOKEN'),
        'messaging_service' => env('TWILIO_MESSAGING_SERVICE_SID'),
    ],

    // Optional card payments (Stripe Checkout). Empty = the "Pay online" buttons are hidden.
    'stripe' => [
        'key' => env('STRIPE_KEY'),
        'secret' => env('STRIPE_SECRET'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
    ],

];
