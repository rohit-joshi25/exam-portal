<?php

return [
    'service_name' => env('SERVICE_NAME', 'student-service'),
    'service_version' => env('SERVICE_VERSION', '1.0.0'),
    'service_address' => env('SERVICE_ADDRESS', '127.0.0.1'),
    'port' => (int) env('PORT', 3012),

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

    'identity_service_url' => env('IDENTITY_SERVICE_URL', 'http://127.0.0.1:3001'),
    'media_service_url' => env('MEDIA_SERVICE_URL', 'http://127.0.0.1:3007'),
    'media_service_enabled' => filter_var(env('MEDIA_SERVICE_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
    'exam_engine_url' => env('EXAM_ENGINE_URL', 'http://127.0.0.1:3003'),

    'notification_enabled' => filter_var(env('NOTIFICATION_SERVICE_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
    'notification_service_url' => env('NOTIFICATION_SERVICE_URL', env('NOTIFICATION_SERVICE_FALLBACK_URL', 'http://172.17.0.1:3017')),
    'notification_timeout' => (int) env('NOTIFICATION_SERVICE_TIMEOUT', 10),
    'student_login_url' => env('STUDENT_LOGIN_URL', 'https://oems.savantxtechnologies.com/student/login'),

    // Temporary mono aggregates (dashboard/results/notifications). Prefer BFF + owning services.
    'legacy_aggregates' => filter_var(env('STUDENT_LEGACY_AGGREGATES', true), FILTER_VALIDATE_BOOLEAN),

    'bulk_import_max_kb' => (int) env('STUDENT_BULK_IMPORT_MAX_KB', 2048),
    'bulk_import_max_rows' => (int) env('STUDENT_BULK_IMPORT_MAX_ROWS', 500),
    'virus_scan_hook_url' => env('STUDENT_VIRUS_SCAN_HOOK_URL'),

    'log_requests' => filter_var(env('LOG_REQUESTS', true), FILTER_VALIDATE_BOOLEAN),
    'log_request_body' => filter_var(env('LOG_REQUEST_BODY', false), FILTER_VALIDATE_BOOLEAN),
    'log_redact_otp' => filter_var(
        env('LOG_REDACT_OTP', env('APP_ENV', 'production') === 'production'),
        FILTER_VALIDATE_BOOLEAN
    ),
];
