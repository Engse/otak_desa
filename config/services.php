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
    | AI Desa (RagService)
    |--------------------------------------------------------------------------
    | Opsional. Default AI_PROVIDER=none artinya AI Desa menjawab secara
    | ekstraktif langsung dari dokumen (tidak butuh jaringan/API key sama
    | sekali - lihat app/Services/RagService.php). Isi AI_PROVIDER=anthropic
    | + ANTHROPIC_API_KEY di .env kalau ingin jawaban dirangkai LLM
    | sungguhan (tetap dibatasi hanya pada dokumen yang berhasil ditemukan).
    */
    'ai' => [
        'provider' => env('AI_PROVIDER', 'none'),
        'key' => env('ANTHROPIC_API_KEY'),
        'model' => env('AI_MODEL', 'claude-sonnet-4-6'),
    ],

];
