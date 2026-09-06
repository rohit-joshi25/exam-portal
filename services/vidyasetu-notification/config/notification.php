<?php

return [
    'service_name' => env('SERVICE_NAME', 'notification-service'),
    'service_version' => env('SERVICE_VERSION', '1.0.0'),
    'service_address' => env('SERVICE_ADDRESS', '127.0.0.1'),
    'port' => (int) env('PORT', 3017),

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

    'log_requests' => filter_var(env('LOG_REQUESTS', true), FILTER_VALIDATE_BOOLEAN),
    'log_request_body' => filter_var(env('LOG_REQUEST_BODY', false), FILTER_VALIDATE_BOOLEAN),
    'log_redact_otp' => filter_var(
        env('LOG_REDACT_OTP', env('APP_ENV', 'production') === 'production'),
        FILTER_VALIDATE_BOOLEAN
    ),

    'mail_enabled' => filter_var(env('NOTIFICATION_MAIL_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
    'sms_enabled' => filter_var(env('NOTIFICATION_SMS_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
    'sms_api_url' => env('SMS_API_URL', ''),
    'sms_api_key' => env('SMS_API_KEY', ''),
    'sms_sender_id' => env('SMS_SENDER_ID', ''),
    'student_login_url' => env('STUDENT_LOGIN_URL', env('APP_URL', 'http://127.0.0.1:3000').'/student/login'),
    'admin_login_url' => env('ADMIN_LOGIN_URL', env('APP_URL', 'http://127.0.0.1:3000').'/admin/login'),
];
