<?php

return [
    'service_name' => env('SERVICE_NAME', 'student-bff'),
    'service_version' => env('SERVICE_VERSION', '1.0.0'),
    'service_address' => env('SERVICE_ADDRESS', '127.0.0.1'),
    'port' => (int) env('PORT', 3015),
    'actor' => 'student',

    'jwt_secret' => env('JWT_SECRET'),
    'jwt_algorithm' => env('JWT_ALGORITHM', 'RS256'),
    'jwt_public_key' => env('JWT_PUBLIC_KEY'),
    'jwt_private_key' => env('JWT_PRIVATE_KEY'),
    'jwt_private_key_passphrase' => env('JWT_PRIVATE_KEY_PASSPHRASE'),
    'jwt_kid' => env('JWT_KID'),
    'jwt_jwks_url' => env('JWT_JWKS_URL'),
    'jwt_jwks_cache_seconds' => (int) env('JWT_JWKS_CACHE_SECONDS', 300),
    'jwt_issuer' => env('JWT_ISSUER', 'oems-identity'),

    'consul_host' => env('CONSUL_HOST', '127.0.0.1'),
    'consul_port' => (int) env('CONSUL_PORT', 8500),
    'consul_register' => filter_var(env('CONSUL_REGISTER', false), FILTER_VALIDATE_BOOLEAN),

    // Outbound key to domain micros — never expose to browser.
    'internal_service_key' => env('INTERNAL_SERVICE_KEY'),
    'timeout' => (int) env('BFF_TIMEOUT', 15),

    'cors_origins' => array_values(array_filter(array_map('trim', explode(',', (string) env(
        'BFF_CORS_ORIGINS',
        'http://127.0.0.1:3000,http://localhost:3000'
    ))))),

    'services' => [
        'identity' => rtrim((string) env('IDENTITY_SERVICE_URL', 'http://127.0.0.1:3001'), '/'),
        'exam_engine' => rtrim((string) env('EXAM_ENGINE_SERVICE_URL', 'http://127.0.0.1:3003'), '/'),
        'proctoring' => rtrim((string) env('PROCTORING_SERVICE_URL', 'http://127.0.0.1:3004'), '/'),
        'media' => rtrim((string) env('MEDIA_SERVICE_URL', 'http://127.0.0.1:3007'), '/'),
        'student' => rtrim((string) env('STUDENT_SERVICE_URL', 'http://127.0.0.1:3012'), '/'),
        'notification' => rtrim((string) env('NOTIFICATION_SERVICE_URL', 'http://127.0.0.1:3018'), '/'),
    ],
];
