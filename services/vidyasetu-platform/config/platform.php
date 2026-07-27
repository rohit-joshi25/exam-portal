<?php

return [
    'service_name' => env('SERVICE_NAME', 'platform-service'),
    'service_version' => env('SERVICE_VERSION', '1.0.0'),
    'service_address' => env('SERVICE_ADDRESS', '127.0.0.1'),
    'port' => (int) env('PORT', 3008),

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

    'internal_service_key' => env('INTERNAL_SERVICE_KEY'),

    /*
    | Comma-separated name=url pairs for microservice health probes.
    | Example: identity-service=http://127.0.0.1:3001,school-service=http://127.0.0.1:3002
    */
    'monitored_services' => env('PLATFORM_MONITORED_SERVICES', implode(',', [
        'identity-service=http://3.110.54.199:3001',
        'school-service=http://3.110.54.199:3002',
        'exam-engine-service=http://3.110.54.199:3003',
        'proctoring-service=http://3.110.54.199:3004',
        'admin-service=http://3.110.54.199:3005',
        'contracts-service=http://3.110.54.199:3006',
        'media-service=http://3.110.54.199:3007',
        'platform-service=http://3.110.54.199:3008',
        'registration-service=http://3.110.54.199:3009',
        'reporting-service=http://3.110.54.199:3010',
        'settings-service=http://3.110.54.199:3011',
        'student-service=http://3.110.54.199:3012',
        'question-bank-service=http://3.110.54.199:3014',
    ])),

    'probe_timeout' => (float) env('PLATFORM_PROBE_TIMEOUT', 2),
];
