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

    'bale' => [
        'bot_token' => env('BALE_BOT_TOKEN'),
        'channel' => env('BALE_CHANNEL_ID'),
    ],

    'divar' => [
        'cookie' => env('DIVAR_COOKIE'),

        'max_pages' => (int) env('DIVAR_MAX_PAGES', 20),

        'batch_size' => (int) env('DIVAR_BATCH_SIZE', 10),

        'listing_delay_us' => (int) env('DIVAR_LISTING_DELAY_US', 500_000),

        'detail_delay_us' => (int) env('DIVAR_DETAIL_DELAY_US', 1_000_000),

        'backoff_base_seconds' => (int) env('DIVAR_BACKOFF_BASE_SECONDS', 2),

        'max_attempts' => (int) env('DIVAR_MAX_ATTEMPTS', 3),

        'mileage_unit_threshold' => (int) env('DIVAR_MILEAGE_UNIT_THRESHOLD', 1000),

        'mileage_unit_multiplier' => (int) env('DIVAR_MILEAGE_UNIT_MULTIPLIER', 1000),

        'max_mileage' => (int) env('DIVAR_MAX_MILEAGE', 200_000),

        /*
        |--------------------------------------------------------------------------
        | Divar cities
        |--------------------------------------------------------------------------
        |
        | Map Divar city ids to their display names in both locales.
        |
        */

        'cities' => [
            1 => ['en' => 'Tehran', 'fa' => 'تهران'],
        ],
    ],
];
