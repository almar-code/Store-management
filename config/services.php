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
   'supabase' => [
    'url' => env('SUPABASE_URL'),
    'secret_key' => env('SUPABASE_SECRET_KEY'),
    'webhook_secret' => env('SUPABASE_WEBHOOK_SECRET'),
    ],
    'stripe' => [
    'key' => env('STRIPE_KEY'),
    'secret' => env('STRIPE_SECRET'),
    'api_version' => env(
        'STRIPE_API_VERSION',
        '2026-09-30.endive'
    ),
    'currency' => env(
        'STRIPE_CURRENCY',
        'sar'
    ),
    'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
],
'gemini' => [
    'key' => env('GEMINI_API_KEY'),
    'embedding_model' => env(
        'GEMINI_EMBEDDING_MODEL',
        'gemini-embedding-2'
    ),
    'vision_model' => env(
        'GEMINI_VISION_MODEL',
        'gemini-2.5-flash'
    ),
    'product_models' => env(
    'GEMINI_PRODUCT_MODELS',
    'gemini-2.5-flash,gemini-3.5-flash-lite,gemini-2.5-flash-lite'
    ),
],
'n8n' => [
    'reports_webhook' => env('N8N_REPORTS_WEBHOOK_URL'),
    'performance_webhook' => env('N8N_PERFORMANCE_WEBHOOK_URL'),
    'instagram_webhook' => env('N8N_INSTAGRAM_WEBHOOK_URL'),
],
'smart_assistant' => [

    'url' => env('AGENT_API_URL'),

    'key' => env('AGENT_API_KEY'),

],

    

];