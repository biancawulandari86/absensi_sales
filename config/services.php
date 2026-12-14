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

    // Jarak jalan laporan rute. Default server demo publik (fair use); isi OSRM_URL bila punya server sendiri.
    'osrm' => [
        'url' => env('OSRM_URL', 'https://router.project-osrm.org'),
        'timeout' => (int) env('OSRM_TIMEOUT', 6),
        'fallback_factor' => (float) env('OSRM_FALLBACK_FACTOR', 1.3),
    ],

    'static_map' => [
        // Peta statis di PDF. OSM publik ada batas pemakaian; produksi besar = ganti PDF_MAP_TILE_URL ke provider tile sendiri.
        'tile_url' => env('PDF_MAP_TILE_URL', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'),
        'user_agent' => env('PDF_MAP_USER_AGENT', 'AbsensiSales/1.0 (laporan PDF)'),
        'max_maps' => (int) env('PDF_MAP_MAX', 5),
        'budget_seconds' => (float) env('PDF_MAP_BUDGET', 12),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
