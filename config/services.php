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

    // Hugging Face token for addons that call Spaces (e.g. „vorlesen“).
    'huggingface' => [
        'token' => env('HUGGINGFACE_TOKEN'),
    ],

    // Gemini API (Google AI Studio) for addons, e.g. „vorlesen“ (speech).
    'gemini' => [
        'key' => env('GEMINI_API_KEY'),
        'tts_model' => env('GEMINI_TTS_MODEL'),
        'tts_voice' => env('GEMINI_TTS_VOICE'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
