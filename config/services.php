<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'identity' => [
        'service_name' => env('AUTH_SERVICE_NAME', 'identity-service'),
        'consul_addr' => env('CONSUL_HTTP_ADDR', 'http://127.0.0.1:8500'),
        'fallback_url' => env('AUTH_SERVICE_FALLBACK_URL', 'http://3.110.54.199:3001'),
        'prefer_fallback' => filter_var(env('AUTH_SERVICE_PREFER_FALLBACK', true), FILTER_VALIDATE_BOOLEAN),
        'timeout' => (int) env('AUTH_SERVICE_TIMEOUT', 15),
        'jwt_secret' => env('AUTH_JWT_SECRET'),
        'internal_service_key' => env('AUTH_INTERNAL_SERVICE_KEY'),
    ],

    'school' => [
        'service_name' => env('SCHOOL_SERVICE_NAME', 'school-service'),
        'consul_addr' => env('CONSUL_HTTP_ADDR', 'http://127.0.0.1:8500'),
        'fallback_url' => env('SCHOOL_SERVICE_FALLBACK_URL', 'http://3.110.54.199:3002'),
        'prefer_fallback' => filter_var(env('SCHOOL_SERVICE_PREFER_FALLBACK', true), FILTER_VALIDATE_BOOLEAN),
        'timeout' => (int) env('SCHOOL_SERVICE_TIMEOUT', 15),
        'internal_service_key' => env('AUTH_INTERNAL_SERVICE_KEY'),
        // Never serve school list/analytics from local monolith DB when school-service is live
        'disable_fallback' => filter_var(env('SCHOOL_SERVICE_DISABLE_FALLBACK', true), FILTER_VALIDATE_BOOLEAN),
    ],

    'exam' => [
        'service_name' => env('EXAM_SERVICE_NAME', 'exam-service'),
        'consul_addr' => env('CONSUL_HTTP_ADDR', 'http://127.0.0.1:8500'),
        // Live Docker host — do not default to local php artisan :3003
        'fallback_url' => env('EXAM_SERVICE_FALLBACK_URL', 'http://3.110.54.199:3003'),
        'prefer_fallback' => filter_var(env('EXAM_SERVICE_PREFER_FALLBACK', true), FILTER_VALIDATE_BOOLEAN),
        'timeout' => (int) env('EXAM_SERVICE_TIMEOUT', 15),
        'internal_service_key' => env('AUTH_INTERNAL_SERVICE_KEY'),
    ],

    'proctoring' => [
        'service_name' => env('PROCTORING_SERVICE_NAME', 'proctoring-service'),
        'consul_addr' => env('CONSUL_HTTP_ADDR', 'http://127.0.0.1:8500'),
        // Live Docker host — prefer this over Consul docker IPs / local artisan
        'fallback_url' => env('PROCTORING_SERVICE_FALLBACK_URL', 'http://3.110.54.199:3004'),
        'prefer_fallback' => filter_var(env('PROCTORING_SERVICE_PREFER_FALLBACK', false), FILTER_VALIDATE_BOOLEAN),
        'enabled' => filter_var(env('PROCTORING_SERVICE_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'timeout' => (int) env('PROCTORING_SERVICE_TIMEOUT', 15),
        'internal_service_key' => env('AUTH_INTERNAL_SERVICE_KEY'),
    ],

    'media' => [
        'service_name' => env('MEDIA_SERVICE_NAME', 'media-service'),
        'consul_addr' => env('CONSUL_HTTP_ADDR', 'http://127.0.0.1:8500'),
        'fallback_url' => env('MEDIA_SERVICE_FALLBACK_URL', 'http://3.110.54.199:3007'),
        'prefer_fallback' => filter_var(env('MEDIA_SERVICE_PREFER_FALLBACK', false), FILTER_VALIDATE_BOOLEAN),
        'enabled' => filter_var(env('MEDIA_SERVICE_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'timeout' => (int) env('MEDIA_SERVICE_TIMEOUT', 15),
        'internal_service_key' => env('AUTH_INTERNAL_SERVICE_KEY'),
    ],

    'admin' => [
        'service_name' => env('ADMIN_SERVICE_NAME', 'admin-service'),
        'consul_addr' => env('CONSUL_HTTP_ADDR', 'http://127.0.0.1:8500'),
        'fallback_url' => env('ADMIN_SERVICE_FALLBACK_URL', 'http://3.110.54.199:3005'),
        'prefer_fallback' => filter_var(env('ADMIN_SERVICE_PREFER_FALLBACK', true), FILTER_VALIDATE_BOOLEAN),
        'enabled' => filter_var(env('ADMIN_SERVICE_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'timeout' => (int) env('ADMIN_SERVICE_TIMEOUT', 15),
        'internal_service_key' => env('AUTH_INTERNAL_SERVICE_KEY'),
    ],

    'question_bank' => [
        'service_name' => env('QUESTION_BANK_SERVICE_NAME', 'question-bank-service'),
        'consul_addr' => env('CONSUL_HTTP_ADDR', 'http://127.0.0.1:8500'),
        'fallback_url' => env('QUESTION_BANK_SERVICE_FALLBACK_URL', 'http://3.110.54.199:3014'),
        'prefer_fallback' => filter_var(env('QUESTION_BANK_SERVICE_PREFER_FALLBACK', false), FILTER_VALIDATE_BOOLEAN),
        'enabled' => filter_var(env('QUESTION_BANK_SERVICE_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'timeout' => (int) env('QUESTION_BANK_SERVICE_TIMEOUT', 15),
        'internal_service_key' => env('AUTH_INTERNAL_SERVICE_KEY'),
    ],

    'settings' => [
        'service_name' => env('SETTINGS_SERVICE_NAME', 'settings-service'),
        'consul_addr' => env('CONSUL_HTTP_ADDR', 'http://127.0.0.1:8500'),
        'fallback_url' => env('SETTINGS_SERVICE_FALLBACK_URL', 'http://3.110.54.199:3011'),
        'prefer_fallback' => filter_var(env('SETTINGS_SERVICE_PREFER_FALLBACK', true), FILTER_VALIDATE_BOOLEAN),
        'enabled' => filter_var(env('SETTINGS_SERVICE_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'timeout' => (int) env('SETTINGS_SERVICE_TIMEOUT', 15),
        'internal_service_key' => env('AUTH_INTERNAL_SERVICE_KEY'),
    ],

    'student' => [
        'service_name' => env('STUDENT_SERVICE_NAME', 'student-service'),
        'consul_addr' => env('CONSUL_HTTP_ADDR', 'http://127.0.0.1:8500'),
        'fallback_url' => env('STUDENT_SERVICE_FALLBACK_URL', 'http://3.110.54.199:3012'),
        'prefer_fallback' => filter_var(env('STUDENT_SERVICE_PREFER_FALLBACK', true), FILTER_VALIDATE_BOOLEAN),
        'enabled' => filter_var(env('STUDENT_SERVICE_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'timeout' => (int) env('STUDENT_SERVICE_TIMEOUT', 15),
        'internal_service_key' => env('AUTH_INTERNAL_SERVICE_KEY'),
    ],

    'contracts' => [
        'service_name' => env('CONTRACTS_SERVICE_NAME', 'contracts-service'),
        'consul_addr' => env('CONSUL_HTTP_ADDR', 'http://127.0.0.1:8500'),
        'fallback_url' => env('CONTRACTS_SERVICE_FALLBACK_URL', 'http://3.110.54.199:3006'),
        'prefer_fallback' => filter_var(env('CONTRACTS_SERVICE_PREFER_FALLBACK', false), FILTER_VALIDATE_BOOLEAN),
        'enabled' => filter_var(env('CONTRACTS_SERVICE_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'timeout' => (int) env('CONTRACTS_SERVICE_TIMEOUT', 15),
        'internal_service_key' => env('AUTH_INTERNAL_SERVICE_KEY'),
    ],

    'registration' => [
        'service_name' => env('REGISTRATION_SERVICE_NAME', 'registration-service'),
        'consul_addr' => env('CONSUL_HTTP_ADDR', 'http://127.0.0.1:8500'),
        'fallback_url' => env('REGISTRATION_SERVICE_FALLBACK_URL', 'http://3.110.54.199:3009'),
        'prefer_fallback' => filter_var(env('REGISTRATION_SERVICE_PREFER_FALLBACK', true), FILTER_VALIDATE_BOOLEAN),
        'enabled' => filter_var(env('REGISTRATION_SERVICE_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'timeout' => (int) env('REGISTRATION_SERVICE_TIMEOUT', 15),
        'internal_service_key' => env('AUTH_INTERNAL_SERVICE_KEY'),
    ],

    'platform' => [
        'service_name' => env('PLATFORM_SERVICE_NAME', 'platform-service'),
        'consul_addr' => env('CONSUL_HTTP_ADDR', 'http://127.0.0.1:8500'),
        'fallback_url' => env('PLATFORM_SERVICE_FALLBACK_URL', 'http://3.110.54.199:3008'),
        'prefer_fallback' => filter_var(env('PLATFORM_SERVICE_PREFER_FALLBACK', true), FILTER_VALIDATE_BOOLEAN),
        'enabled' => filter_var(env('PLATFORM_SERVICE_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'timeout' => (int) env('PLATFORM_SERVICE_TIMEOUT', 15),
        'internal_service_key' => env('AUTH_INTERNAL_SERVICE_KEY'),
    ],

    'reporting' => [
        'service_name' => env('REPORTING_SERVICE_NAME', 'reporting-service'),
        'consul_addr' => env('CONSUL_HTTP_ADDR', 'http://127.0.0.1:8500'),
        'fallback_url' => env('REPORTING_SERVICE_FALLBACK_URL', 'http://3.110.54.199:3010'),
        'prefer_fallback' => filter_var(env('REPORTING_SERVICE_PREFER_FALLBACK', true), FILTER_VALIDATE_BOOLEAN),
        'enabled' => filter_var(env('REPORTING_SERVICE_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'timeout' => (int) env('REPORTING_SERVICE_TIMEOUT', 15),
        'internal_service_key' => env('AUTH_INTERNAL_SERVICE_KEY'),
    ],

    'notification' => [
        'service_name' => env('NOTIFICATION_SERVICE_NAME', 'notification-service'),
        'consul_addr' => env('CONSUL_HTTP_ADDR', 'http://127.0.0.1:8500'),
        'fallback_url' => env('NOTIFICATION_SERVICE_FALLBACK_URL', ''),
        'prefer_fallback' => filter_var(env('NOTIFICATION_SERVICE_PREFER_FALLBACK', true), FILTER_VALIDATE_BOOLEAN),
        'enabled' => filter_var(env('NOTIFICATION_SERVICE_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
        'timeout' => (int) env('NOTIFICATION_SERVICE_TIMEOUT', 15),
        'internal_service_key' => env('AUTH_INTERNAL_SERVICE_KEY'),
    ],

    // Backward compatibility alias
    'student_auth' => [
        'service_name' => env('AUTH_SERVICE_NAME', 'identity-service'),
        'consul_addr' => env('CONSUL_HTTP_ADDR', 'http://127.0.0.1:8500'),
        'fallback_url' => env('AUTH_SERVICE_FALLBACK_URL', 'http://3.110.54.199:3001'),
        'prefer_fallback' => filter_var(env('AUTH_SERVICE_PREFER_FALLBACK', true), FILTER_VALIDATE_BOOLEAN),
        'timeout' => (int) env('AUTH_SERVICE_TIMEOUT', 15),
        'jwt_secret' => env('AUTH_JWT_SECRET'),
        'internal_service_key' => env('AUTH_INTERNAL_SERVICE_KEY'),
    ],

];
