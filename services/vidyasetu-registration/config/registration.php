<?php

return [
    'service_name' => env('SERVICE_NAME', 'registration-service'),
    'service_version' => env('SERVICE_VERSION', '1.0.0'),
    'service_address' => env('SERVICE_ADDRESS', '127.0.0.1'),
    'port' => (int) env('PORT', 3009),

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

    'identity_service_url' => env('IDENTITY_SERVICE_URL', env('IDENTITY_SERVICE_FALLBACK_URL', 'http://127.0.0.1:3001')),
    'identity_timeout' => (int) env('IDENTITY_SERVICE_TIMEOUT', 15),

    'notification_service_url' => env('NOTIFICATION_SERVICE_URL', env('NOTIFICATION_SERVICE_FALLBACK_URL', '')),
    'notification_timeout' => (int) env('NOTIFICATION_SERVICE_TIMEOUT', 10),
    'notification_enabled' => filter_var(env('NOTIFICATION_SERVICE_ENABLED', false), FILTER_VALIDATE_BOOLEAN),

    'log_requests' => filter_var(env('LOG_REQUESTS', true), FILTER_VALIDATE_BOOLEAN),
    'log_request_body' => filter_var(env('LOG_REQUEST_BODY', false), FILTER_VALIDATE_BOOLEAN),
    'log_redact_otp' => filter_var(
        env('LOG_REDACT_OTP', env('APP_ENV', 'production') === 'production'),
        FILTER_VALIDATE_BOOLEAN
    ),

    /*
    | Temporary: allow olympiad registration to complete without a payment gateway.
    | When true and the school has no active_payment_gateway, fees are marked paid
    | as gateway "bypass". Turn off once Razorpay/Cashfree/PayPal is configured.
    */
    'payment_bypass' => filter_var(env('OLYMPIAD_PAYMENT_BYPASS', false), FILTER_VALIDATE_BOOLEAN),
];