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

    // Mekari Qontak Omnichannel — sumber data percakapan TAKON SOBAT (WhatsApp).
    // Token bertipe Bearer (berlaku ~1 tahun). Kosongkan untuk menonaktifkan.
    'qontak' => [
        'token' => env('QONTAK_API_TOKEN'),
        'base_url' => env('QONTAK_BASE_URL', 'https://service-chat.qontak.com/api/open/v1'),
        // Channel sumber TAKON SOBAT. Kosong = SEMUA channel Mekari digabung.
        // Isi (mis. "wa_cloud") jika ingin membatasi ke satu channel saja.
        'takon_channel' => env('QONTAK_TAKON_CHANNEL', ''),
    ],

    // API Portal Pegawai Sipeba (menu "Barang Saya"). Dipanggil server-ke-server;
    // token TIDAK PERNAH dikirim ke browser. Kosongkan untuk menonaktifkan (→ 503).
    // Kontrak: sipeba/docs/PORTAL-API.md.
    'sipeba_portal' => [
        'url' => env('SIPEBA_PORTAL_URL'),
        'token' => env('SIPEBA_PORTAL_TOKEN'),
    ],

    // Web Push: kabar ke HP pegawai walau Laporan ditutup. Buat kunci dengan
    // `php artisan laporan:vapid`. Kosong = push nonaktif (lonceng tetap jalan).
    'webpush' => [
        'public_key' => env('VAPID_PUBLIC_KEY'),
        'private_key' => env('VAPID_PRIVATE_KEY'),
        'subject' => env('VAPID_SUBJECT', 'https://laporan.dpmptsp-surabaya.my.id'),
    ],

    // Telegram Bot — pengiriman laporan PDF otomatis ke grup.
    'telegram' => [
        'token' => env('TELEGRAM_BOT_TOKEN'),
        // Grup/chat tujuan laporan harian & mingguan (mis. -1003xxxxxxxxx).
        'report_chat_id' => env('TELEGRAM_REPORT_CHAT_ID'),
    ],

    // WhatsApp via WAHA (self-hosted, engine NOWEB/Baileys). Dijalankan lokal
    // via Docker (127.0.0.1). Manajemen sesi (scan QR, pilih grup) dilakukan
    // dari dalam aplikasi. Grup tujuan disimpan di tabel settings (runtime).
    'whatsapp' => [
        'url' => env('WAHA_URL', 'http://127.0.0.1:3025'),
        'api_key' => env('WAHA_API_KEY'),
        'session' => env('WAHA_SESSION', 'default'),
    ],

    // Google Analytics 4 (GA4) Data API — statistik pengunjung website (Firebase
    // Analytics mengalir ke GA4). Auth via service account (email SA didaftarkan
    // sebagai Viewer di tiap property). Kosongkan/hapus file untuk menonaktifkan.
    'ga' => [
        // Path file JSON kunci service account. Default di storage/app/google.
        'credentials' => env('GA_CREDENTIALS', storage_path('app/google/ga-service-account.json')),

        // Metrik yang dihitung sebagai "pengunjung".
        'metric' => env('GA_METRIC', 'totalUsers'),

        // Pemetaan property GA4 -> jenis layanan pada kategori Pengunjung Online MPP.
        // host  : opsional; jika diisi, hanya hitung trafik hostName ini (buang noise dev).
        // mode  : 'set' = timpa (sumber tunggal); 'max' = ambil terbesar vs nilai
        //         tersimpan (dipakai bila jenis layanan juga diisi sumber lain, mis. SSO).
        'properties' => [
            ['property_id' => '523288695', 'jenis_layanan' => 'KALKULATOR INVESTASI', 'host' => null, 'mode' => 'set'],
            ['property_id' => '523252702', 'jenis_layanan' => 'PETA POTENSI', 'host' => null, 'mode' => 'set'],
            ['property_id' => '523259340', 'jenis_layanan' => 'SIPINTAR', 'host' => 'dpm-ptsp.surabaya.go.id', 'mode' => 'max'],
        ],
    ],

];
