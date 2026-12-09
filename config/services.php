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

    /*
    |--------------------------------------------------------------------------
    | Konfigurasi AI DesaAI
    |--------------------------------------------------------------------------
    |
    | Diatur lewat .env: AI_API_URL, AI_API_KEY, AI_MODEL, AI_TIMEOUT.
    | Endpoint harus kompatibel format chat-completions OpenAI
    | (mis. OpenRouter atau endpoint kompatibel Gemini). Tanpa AI_API_KEY,
    | asisten berjalan dalam Mode Demo berbasis templat lokal.
    |
    */

    'ai' => [
        'url' => env('AI_API_URL', 'https://openrouter.ai/api/v1/chat/completions'),
        'key' => env('AI_API_KEY'),
        'model' => env('AI_MODEL', 'openai/gpt-4o-mini'),
        'timeout' => env('AI_TIMEOUT', 20),
    ],

];
