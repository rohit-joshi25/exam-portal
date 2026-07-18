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

    'consul_host' => env('CONSUL_HOST', '127.0.0.1'),
    'consul_port' => (int) env('CONSUL_PORT', 8500),
    'consul_register' => filter_var(env('CONSUL_REGISTER', true), FILTER_VALIDATE_BOOLEAN),

    'internal_service_key' => env('INTERNAL_SERVICE_KEY'),

    // When true, ExamPayloadCache fetches question rows via question-bank HTTP (falls back to local DB).
    'question_bank_enabled' => filter_var(env('QUESTION_BANK_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
    'question_bank_url' => env('QUESTION_BANK_SERVICE_FALLBACK_URL', 'http://127.0.0.1:3014'),
    'question_bank_timeout' => (int) env('QUESTION_BANK_SERVICE_TIMEOUT', 15),
];
