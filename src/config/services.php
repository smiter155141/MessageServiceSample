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

    'mss' => [
        'endpoint_credential_profiles' => [
            'discord_default' => [
                'name' => 'Discord Default',
                'provider' => 'discord',
                'credentials' => [
                    'bot_token' => env('MSS_DISCORD_DEFAULT_BOT_TOKEN'),
                    'channel_id' => env('MSS_DISCORD_DEFAULT_CHANNEL_ID'),
                ],
            ],

            'google_chat_default' => [
                'name' => 'Google Chat Default',
                'provider' => 'google_chat',
                'credentials' => [
                    'webhook_url' => env('MSS_GOOGLE_CHAT_DEFAULT_WEBHOOK_URL'),
                ],
            ],

            'line_default' => [
                'name' => 'LINE Default',
                'provider' => 'line',
                'credentials' => [
                    'channel_access_token' => env('MSS_LINE_DEFAULT_CHANNEL_ACCESS_TOKEN'),
                    'recipient_id' => env('MSS_LINE_DEFAULT_RECIPIENT_ID'),
                ],
            ],
        ],
        'failure_groups' => [
            'development' => env('MSS_FAILURE_GROUP_DEVELOPMENT'),
            'testing' => env('MSS_FAILURE_GROUP_TESTING'),
            'production' => env('MSS_FAILURE_GROUP_PRODUCTION'),
        ],
    ],
];
