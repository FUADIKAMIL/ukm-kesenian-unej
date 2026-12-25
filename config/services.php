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

    'supabase' => [
        'url' => rtrim((string) env('SUPABASE_URL', ''), '/'),
        'key' => env('SUPABASE_SERVICE_ROLE_KEY'),
        'bucket' => env('SUPABASE_STORAGE_BUCKET', 'media'),
    ],

    'youtube' => ['channel' => env('YOUTUBE_CHANNEL_ID', 'UCulZTkyrDiKcAjPHVIbtx_g'), 'key' => env('YOUTUBE_API_KEY')],

    'wordpress' => [
        'urls' => array_values(array_filter(array_map(
            fn ($u) => rtrim(trim((string) $u), '/'),
            [
                env('WORDPRESS_URL', ''),
                env('WORDPRESS_URL_2', ''),
            ]
        ))),
        'username' => env('WORDPRESS_USERNAME'),
        'password' => env('WORDPRESS_APP_PASSWORD'),
        'per_page' => (int) env('WORDPRESS_PER_PAGE', 20),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];

