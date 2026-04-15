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
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'google' => [
        'gcp' => [
            'credentials' => base_path('gcp-service-account.json'),
            'oauth' => [
                'file' => base_path('gcp-oauth-client.json'),
                'refresh_token' => env('GOOGLE_CLOUD_OAUTH_REFRESH_TOKEN'),
            ],
        ],
        'drive' => [
            'transactions_folder_id' => env('GOOGLE_DRIVE_TRANSACTIONS_FOLDER_ID'),
            'sat_documents_folder' => env('GOOGLE_DRIVE_SAT_DOCUMENTS_FOLDER'),
            'zip_folder_id' => env('GOOGLE_DRIVE_ZIP_FOLDER_ID'),
        ],
    ],

    'onesignal' => [
        'app_id' => env('ONESIGNAL_APP_ID'),
        'rest_api_key' => env('ONESIGNAL_REST_API_KEY'),
        'guzzle_client_timeout' => env('ONESIGNAL_GUZZLE_CLIENT_TIMEOUT', 0),
        'notifications' => [
            'enabled' => env('ONESIGNAL_NOTIFICATIONS_ENABLED', false),
            'templates' => [
                'failed_login' => env('ONESIGNAL_NOTIFICATIONS_FAILED_LOGIN_TEMPLATE_ID', null),
                'new_device' => env('ONESIGNAL_NOTIFICATIONS_NEW_DEVICE_TEMPLATE_ID', null),
                'forgot_password' => env('ONESIGNAL_NOTIFICATIONS_FORGOT_PASSWORD_TEMPLATE_ID', null),
                'new_user' => env('ONESIGNAL_NOTIFICATIONS_NEW_USER_TEMPLATE_ID', null),
                'invitation' => env('ONESIGNAL_NOTIFICATIONS_INVITATION_TEMPLATE_ID', null),
            ],
        ],
        'throw' => true,
    ],

    'poppler' => [
        'bin' => [
            'path' => '/usr/bin/poppler',
        ]
    ],

    'camelot' => [
        'bin' => [
            'path' => env('CAMELOT_BIN_PATH', 'camelot'),
            'env' => env('CAMELOT_ENV_BIN_PATH'),
        ]
    ]

];
