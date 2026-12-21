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

    'open_library' => [
        // Open Library asks for a User-Agent that identifies the app.
        'user_agent' => 'releia/'.env('NATIVEPHP_APP_VERSION', '0.1.0').' (https://github.com/enzobreisc/releia)',
    ],

    'ollama' => [
        'url' => env('OLLAMA_URL', 'http://localhost:11434'),
        'chat_model' => env('OLLAMA_CHAT_MODEL', 'qwen3.5:4b'),
        'two_pass' => (bool) env('OLLAMA_TWO_PASS', false),
        'timeout' => (int) env('OLLAMA_CHAT_TIMEOUT', 60),
        'context_tokens' => (int) env('OLLAMA_CONTEXT_TOKENS', 16384),
        'answer_tokens' => (int) env('OLLAMA_ANSWER_TOKENS', 1024),
    ],

    'searxng' => [
        'url' => env('SEARXNG_URL', 'http://localhost:8888'),
        'timeout' => (int) env('SEARXNG_TIMEOUT', 8),
    ],

    'google_books' => [
        // Optional: without a key the quota is shared and usually returns 429.
        'key' => env('GOOGLE_BOOKS_API_KEY'),
    ],

];
