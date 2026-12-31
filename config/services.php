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

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    // Kredensial Telegram dibaca lewat config() (bukan env() di controller)
    // agar tetap terbaca setelah `php artisan config:cache` di produksi.
    'telegram' => [
        'api_id' => env('TELEGRAM_API_ID'),
        'api_hash' => env('TELEGRAM_API_HASH'),
        // Lokal/VPS: http://127.0.0.1:8001
        // Render:    https://<service>.onrender.com/telebulk
        'service_url' => env('TELEBULK_SERVICE_URL', 'http://127.0.0.1:8001'),
        // Token bersama Laravel <-> layanan Python (wajib di Render agar
        // endpoint broadcast/OTP tidak bisa dipanggil orang lain).
        'service_token' => env('SERVICE_TOKEN'),
        // Cold start Render gratis bisa ~1 menit.
        'wake_timeout' => (int) env('TELEBULK_WAKE_TIMEOUT', 90),
    ],

    'ocr' => [
        'autostart' => env('OCR_AUTOSTART', true),
        // Lokal/VPS: http://127.0.0.1:8002
        // Render:    https://<service>.onrender.com/ocr
        'service_url' => env('OCR_SERVICE_URL', 'http://127.0.0.1:8002'),
        'service_token' => env('SERVICE_TOKEN'),
        'timeout' => (int) env('OCR_TIMEOUT', 180),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

];
