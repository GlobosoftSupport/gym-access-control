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

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Gym Access Services
    |--------------------------------------------------------------------------
    */

    'mindbody' => [
        'base_url' => env('MINDBODY_BASE_URL', 'https://api.mindbodyonline.com'),
        'api_key' => env('MINDBODY_API_KEY'),
        'username' => env('MINDBODY_USERNAME', 'it@society.qa'),
        'password' => env('MINDBODY_PASSWORD', 'Society@Q901&'),
        'site_id' => env('MINDBODY_SITE_ID'),
    ],

    'skipcash' => [
        'base_url' => env('SKIPCASH_BASE_URL', 'https://api.skipcash.com'),
        'api_key' => env('SKIPCASH_API_KEY'),
        'merchant_id' => env('SKIPCASH_MERCHANT_ID'),
        'secret_key' => env('SKIPCASH_SECRET_KEY'),
        'webhook_secret' => env('SKIPCASH_WEBHOOK_SECRET'),
    ],

    'openpath' => [
        'base_url' => env('OPENPATH_BASE_URL', 'https://api.openpath.com'),
        'api_token' => env('OPENPATH_API_TOKEN', 'dummy_token_12345'),
        'organization_id' => env('OPENPATH_ORGANIZATION_ID', 'dummy_org_123'),
        'webhook_secret' => env('OPENPATH_WEBHOOK_SECRET'),
    ],

    'dahua' => [
        'device_ip' => env('DAHUA_DEVICE_IP'),
        'device_port' => env('DAHUA_DEVICE_PORT', 80),
        'username' => env('DAHUA_USERNAME', 'admin'),
        'password' => env('DAHUA_PASSWORD'),
        'webhook_endpoint' => env('DAHUA_WEBHOOK_ENDPOINT', '/api/dahua/webhook'),
    ],

];
