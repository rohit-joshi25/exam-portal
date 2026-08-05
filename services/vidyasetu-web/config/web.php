<?php

return [
    'service_name' => env('SERVICE_NAME', 'vidyasetu-web'),
    'service_version' => env('SERVICE_VERSION', '1.0.0'),
    'port' => (int) env('PORT', 3013),

    'identity_url' => rtrim((string) env('IDENTITY_SERVICE_URL', 'http://127.0.0.1:3001'), '/'),
    'identity_timeout' => (int) env('IDENTITY_TIMEOUT', 15),
    'internal_service_key' => env('INTERNAL_SERVICE_KEY'),

    // Server-side only — welcome portal links (never expose key to browser).
    'settings_url' => rtrim((string) env('SETTINGS_SERVICE_URL', 'http://127.0.0.1:3011'), '/'),
    'settings_timeout' => (int) env('SETTINGS_TIMEOUT', 10),

    // Olympiad / public registration (never expose key to browser).
    'registration_url' => rtrim((string) env('REGISTRATION_SERVICE_URL', 'http://127.0.0.1:3009'), '/'),
    'registration_timeout' => (int) env('REGISTRATION_TIMEOUT', 20),

    'bff_timeout' => (int) env('BFF_TIMEOUT', 15),
    'bffs' => [
        'student' => rtrim((string) env('STUDENT_BFF_URL', 'http://127.0.0.1:3015'), '/'),
        'admin' => rtrim((string) env('ADMIN_BFF_URL', 'http://127.0.0.1:3016'), '/'),
        'superadmin' => rtrim((string) env('SUPERADMIN_BFF_URL', 'http://127.0.0.1:3017'), '/'),
    ],
];
