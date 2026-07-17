<?php

return [
    'service_name' => env('SERVICE_NAME', 'media-service'),
    'service_version' => env('SERVICE_VERSION', '1.0.0'),
    'service_address' => env('SERVICE_ADDRESS', '127.0.0.1'),
    'port' => (int) env('PORT', 3007),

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
    'consul_register' => filter_var(env('CONSUL_REGISTER', true), FILTER_VALIDATE_BOOLEAN),

    'internal_service_key' => env('INTERNAL_SERVICE_KEY'),

    'default_disk' => env('FILESYSTEM_DISK', 'local'),
    'presign_upload_ttl_minutes' => (int) env('MEDIA_PRESIGN_UPLOAD_TTL', 15),
    'presign_download_ttl_minutes' => (int) env('MEDIA_PRESIGN_DOWNLOAD_TTL', 15),
    'max_upload_bytes' => (int) env('MEDIA_MAX_UPLOAD_BYTES', 15_728_640),

    'allowed_mimes' => [
        'image/jpeg',
        'image/jpg',
        'image/png',
        'image/webp',
        'application/pdf',
        'text/csv',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    ],
];
