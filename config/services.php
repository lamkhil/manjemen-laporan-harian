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

    // Cloudflare Turnstile (captcha login). Kosongkan untuk menonaktifkan captcha.
    'turnstile' => [
        'site_key' => env('TURNSTILE_SITE_KEY'),
        'secret_key' => env('TURNSTILE_SECRET_KEY'),
    ],

    // SSO DPMPTSP Surabaya — sumber data pengunjung (SIPINTAR & Website).
    // Dipakai oleh command sinkronisasi terjadwal. Kosongkan untuk menonaktifkan.
    'dpmptsp_sso' => [
        'username' => env('DPMPTSP_SSO_USERNAME'),
        'password' => env('DPMPTSP_SSO_PASSWORD'),
        // NIK admin level "su" yang terdaftar di SSO (parameter "pelayanan").
        'pelayanan' => env('DPMPTSP_SSO_PELAYANAN'),
        'sipintar_url' => env('DPMPTSP_SSO_SIPINTAR_URL', 'https://dpm-ptsp.surabaya.go.id/sso/apisipintar.php'),
        'pengunjung_url' => env('DPMPTSP_SSO_PENGUNJUNG_URL', 'https://dpm-ptsp.surabaya.go.id/sso/apipengunjung.php'),
        'lokasi' => env('DPMPTSP_SSO_LOKASI', 'Surabaya'),
    ],

];
