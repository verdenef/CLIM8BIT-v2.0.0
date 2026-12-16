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
        'key_1' => env('OPENWEATHER_API_KEY_1'),
        'key_2' => env('OPENWEATHER_API_KEY_2'),
        'key_3' => env('OPENWEATHER_API_KEY_3'),
        'key_4' => env('OPENWEATHER_API_KEY_4'),
    ],

    'firebase' => [
        // Set to false to run on the local database only, for example in tests or Docker.
        'enabled' => env('FIREBASE_ENABLED', true),
        'credentials' => env('FIREBASE_CREDENTIALS', base_path('../key/clim8bit-firebase-adminsdk-fbsvc-6aa18172f7.json')),
        'project_id' => env('FIREBASE_PROJECT_ID', 'clim8bit'),
        'database_url' => env('FIREBASE_DATABASE_URL'),
    ],

];
