<?php

return [
    'service_name' => env('SERVICE_NAME', 'exam-service'),
    'service_version' => env('SERVICE_VERSION', '1.0.0'),
    'service_address' => env('SERVICE_ADDRESS', '127.0.0.1'),
    'port' => (int) env('PORT', 3003),

    'jwt_secret' => env('JWT_SECRET'),
    'jwt_algorithm' => env('JWT_ALGORITHM', 'RS256'),
    'jwt_public_key' => env('JWT_PUBLIC_KEY'),
    'jwt_private_key' => env('JWT_PRIVATE_KEY'),
    'jwt_private_key_passphrase' => env('JWT_PRIVATE_KEY_PASSPHRASE'),
    'jwt_kid' => env('JWT_KID'),
    'jwt_jwks_url' => env('JWT_JWKS_URL'),
    'jwt_jwks_cache_seconds' => (int) env('JWT_JWKS_CACHE_SECONDS', 300),
    'jwt_issuer' => env('JWT_ISSUER', 'oems-identity'),
    'jwt_expires_in' => (int) env('JWT_EXPIRES_IN', 3600),
    'jwt_refresh_expires_in' => (int) env('JWT_REFRESH_EXPIRES_IN', 1209600),

    'consul_host' => env('CONSUL_HOST', '127.0.0.1'),
    'consul_port' => (int) env('CONSUL_PORT', 8500),
    // Prefer false unless Consul is reachable from the container network.
    'consul_register' => filter_var(env('CONSUL_REGISTER', false), FILTER_VALIDATE_BOOLEAN),

    'internal_service_key' => env('INTERNAL_SERVICE_KEY'),

    // Log each API request (method, path, status, duration_ms, request/response bodies).
    'log_requests' => filter_var(env('LOG_REQUESTS', true), FILTER_VALIDATE_BOOLEAN),
    // Mask otp/challenge_id in request logs. Defaults to true in production, false otherwise.
    'log_redact_otp' => filter_var(
        env('LOG_REDACT_OTP', env('APP_ENV', 'production') === 'production'),
        FILTER_VALIDATE_BOOLEAN
    ),

    // When true, ExamPayloadCache fetches question rows via question-bank HTTP (falls back to local DB).
    'question_bank_enabled' => filter_var(env('QUESTION_BANK_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
    'question_bank_url' => env('QUESTION_BANK_SERVICE_FALLBACK_URL', 'http://127.0.0.1:3014'),
    'question_bank_timeout' => (int) env('QUESTION_BANK_SERVICE_TIMEOUT', 15),

    // Notification / event sink (optional). Empty = log-only emit.
    'notification_service_url' => env('NOTIFICATION_SERVICE_URL', ''),

    // BFF base URL for result.notify with PDF (preferred over direct notification emit).
    'frontend_notify_url' => env('FRONTEND_NOTIFY_URL', 'http://172.17.0.1:3000'),

    // Heartbeat: Redis presence; sparse MySQL sync interval (seconds). 0 = Redis only.
    'heartbeat_db_sync_seconds' => (int) env('HEARTBEAT_DB_SYNC_SECONDS', 60),
];
