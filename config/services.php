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

    'doit' => [
        'enabled' => filter_var(env('DOIT_ENABLED', true), FILTER_VALIDATE_BOOL),
        'base_url' => env('DOIT_BASE_URL', 'https://pay.doit.id'),
        'api_key' => env('DOIT_API_KEY'),
        'webhook_secret' => env('DOIT_WEBHOOK_SECRET'),
        'webhook_tolerance' => (int) env('DOIT_WEBHOOK_TOLERANCE', 300),
        'verify_ssl' => env('DOIT_VERIFY_SSL', true),
    ],

];
