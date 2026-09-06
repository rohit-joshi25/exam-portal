<?php

return [
    'service_name' => env('SERVICE_NAME', 'identity-service'),
    'service_version' => env('SERVICE_VERSION', '1.0.0'),
    'service_address' => env('SERVICE_ADDRESS', '127.0.0.1'),
    'port' => (int) env('PORT', 3001),

    'jwt_secret' => env('JWT_SECRET'),
    'jwt_algorithm' => env('JWT_ALGORITHM', 'HS256'),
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

    'otp_cache_store' => env('OTP_CACHE_STORE', env('CACHE_STORE', 'redis')),

    // Log each API request (method, path, status, duration_ms) to the default log channel.
    'log_requests' => filter_var(env('LOG_REQUESTS', true), FILTER_VALIDATE_BOOLEAN),
    // Mask otp/challenge_id in request logs. Defaults to true in production, false otherwise.
    // On a shared "dev" host with APP_ENV=production, set LOG_REDACT_OTP=false explicitly.
    'log_redact_otp' => filter_var(
        env('LOG_REDACT_OTP', env('APP_ENV', 'production') === 'production'),
        FILTER_VALIDATE_BOOLEAN
    ),

    // Dev only: force fixed OTP (also on when APP_ENV=local). Never leave true in real production.
    'otp_static' => filter_var(env('OTP_STATIC', false), FILTER_VALIDATE_BOOLEAN),
    'otp_static_value' => env('OTP_STATIC_VALUE', '123456'),

    'otp_ttl_minutes' => (int) env('OTP_TTL_MINUTES', 10),
    'otp_challenge_ttl_minutes' => (int) env('OTP_CHALLENGE_TTL_MINUTES', 10),
    'otp_send_cooldown_seconds' => (int) env('OTP_SEND_COOLDOWN_SECONDS', 60),
    'otp_max_verify_attempts' => (int) env('OTP_MAX_VERIFY_ATTEMPTS', 5),
    'otp_verify_lock_minutes' => (int) env('OTP_VERIFY_LOCK_MINUTES', 15),

    // Optional: POST login events to reporting-service
    'reporting_service_url' => env('REPORTING_SERVICE_URL'),

    // Optional: send OTP email via notification-service (falls back to local SMTP)
    'notification_service_url' => env('NOTIFICATION_SERVICE_URL'),
    'notification_enabled' => filter_var(env('NOTIFICATION_SERVICE_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
];
