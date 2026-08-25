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
        'fallback_url' => env('AUTH_SERVICE_FALLBACK_URL', 'http://172.17.0.1:3001'),
        'timeout' => (int) env('AUTH_SERVICE_TIMEOUT', 15),
        'jwt_secret' => env('AUTH_JWT_SECRET'),
        'internal_service_key' => env('AUTH_INTERNAL_SERVICE_KEY'),
    ],

    'school' => [
        'service_name' => env('SCHOOL_SERVICE_NAME', 'school-service'),
        'consul_addr' => env('CONSUL_HTTP_ADDR', 'http://127.0.0.1:8500'),
        'fallback_url' => env('SCHOOL_SERVICE_FALLBACK_URL', 'http://172.17.0.1:3002'),
        'timeout' => (int) env('SCHOOL_SERVICE_TIMEOUT', 15),
        'internal_service_key' => env('AUTH_INTERNAL_SERVICE_KEY'),
    ],

    'exam' => [
        'service_name' => env('EXAM_SERVICE_NAME', 'exam-service'),
        'consul_addr' => env('CONSUL_HTTP_ADDR', 'http://127.0.0.1:8500'),
        'fallback_url' => env('EXAM_SERVICE_FALLBACK_URL', 'http://172.17.0.1:3003'),
        'timeout' => (int) env('EXAM_SERVICE_TIMEOUT', 15),
        'internal_service_key' => env('AUTH_INTERNAL_SERVICE_KEY'),
    ],

    'proctoring' => [
        'service_name' => env('PROCTORING_SERVICE_NAME', 'proctoring-service'),
        'consul_addr' => env('CONSUL_HTTP_ADDR', 'http://127.0.0.1:8500'),
        'fallback_url' => env('PROCTORING_SERVICE_FALLBACK_URL', 'http://172.17.0.1:3004'),
        'timeout' => (int) env('PROCTORING_SERVICE_TIMEOUT', 15),
        'internal_service_key' => env('AUTH_INTERNAL_SERVICE_KEY'),
    ],

    'media' => [
        'service_name' => env('MEDIA_SERVICE_NAME', 'media-service'),
        'consul_addr' => env('CONSUL_HTTP_ADDR', 'http://127.0.0.1:8500'),
        'fallback_url' => env('MEDIA_SERVICE_FALLBACK_URL', 'http://172.17.0.1:3007'),
        'prefer_fallback' => filter_var(env('MEDIA_SERVICE_PREFER_FALLBACK', true), FILTER_VALIDATE_BOOLEAN),
        'enabled' => filter_var(env('MEDIA_SERVICE_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'timeout' => (int) env('MEDIA_SERVICE_TIMEOUT', 15),
        'internal_service_key' => env('AUTH_INTERNAL_SERVICE_KEY'),
    ],

    'student' => [
        'service_name' => env('STUDENT_SERVICE_NAME', 'student-service'),
        'consul_addr' => env('CONSUL_HTTP_ADDR', 'http://127.0.0.1:8500'),
        'fallback_url' => env('STUDENT_SERVICE_FALLBACK_URL', 'http://172.17.0.1:3012'),
        'prefer_fallback' => filter_var(env('STUDENT_SERVICE_PREFER_FALLBACK', true), FILTER_VALIDATE_BOOLEAN),
        'enabled' => filter_var(env('STUDENT_SERVICE_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'timeout' => (int) env('STUDENT_SERVICE_TIMEOUT', 15),
        'internal_service_key' => env('AUTH_INTERNAL_SERVICE_KEY'),
    ],

    'admin' => [
        'service_name' => env('ADMIN_SERVICE_NAME', 'admin-service'),
        'consul_addr' => env('CONSUL_HTTP_ADDR', 'http://127.0.0.1:8500'),
        'fallback_url' => env('ADMIN_SERVICE_FALLBACK_URL', 'http://172.17.0.1:3005'),
        'prefer_fallback' => filter_var(env('ADMIN_SERVICE_PREFER_FALLBACK', true), FILTER_VALIDATE_BOOLEAN),
        'enabled' => filter_var(env('ADMIN_SERVICE_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'timeout' => (int) env('ADMIN_SERVICE_TIMEOUT', 15),
        'internal_service_key' => env('AUTH_INTERNAL_SERVICE_KEY'),
    ],

    'registration' => [
        'service_name' => env('REGISTRATION_SERVICE_NAME', 'registration-service'),
        'consul_addr' => env('CONSUL_HTTP_ADDR', 'http://127.0.0.1:8500'),
        'fallback_url' => env('REGISTRATION_SERVICE_FALLBACK_URL', 'http://172.17.0.1:3009'),
        'prefer_fallback' => filter_var(env('REGISTRATION_SERVICE_PREFER_FALLBACK', true), FILTER_VALIDATE_BOOLEAN),
        'enabled' => filter_var(env('REGISTRATION_SERVICE_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'timeout' => (int) env('REGISTRATION_SERVICE_TIMEOUT', 15),
        'internal_service_key' => env('AUTH_INTERNAL_SERVICE_KEY'),
        // Eloquent fallback only — live path uses registration-service OLYMPIAD_PAYMENT_BYPASS
        'payment_bypass' => filter_var(env('OLYMPIAD_PAYMENT_BYPASS', false), FILTER_VALIDATE_BOOLEAN),
    ],

    'question_bank' => [
        'service_name' => env('QUESTION_BANK_SERVICE_NAME', 'question-bank-service'),
        'consul_addr' => env('CONSUL_HTTP_ADDR', 'http://127.0.0.1:8500'),
        'fallback_url' => env('QUESTION_BANK_SERVICE_FALLBACK_URL', 'http://172.17.0.1:3014'),
        'prefer_fallback' => filter_var(env('QUESTION_BANK_SERVICE_PREFER_FALLBACK', true), FILTER_VALIDATE_BOOLEAN),
        'enabled' => filter_var(env('QUESTION_BANK_SERVICE_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'timeout' => (int) env('QUESTION_BANK_SERVICE_TIMEOUT', 15),
        'internal_service_key' => env('AUTH_INTERNAL_SERVICE_KEY'),
    ],

    'support' => [
        'service_name' => env('SUPPORT_SERVICE_NAME', 'support-service'),
        'consul_addr' => env('CONSUL_HTTP_ADDR', 'http://127.0.0.1:8500'),
        'fallback_url' => env('SUPPORT_SERVICE_FALLBACK_URL', 'http://172.17.0.1:3015'),
        'prefer_fallback' => filter_var(env('SUPPORT_SERVICE_PREFER_FALLBACK', true), FILTER_VALIDATE_BOOLEAN),
        'enabled' => filter_var(env('SUPPORT_SERVICE_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'timeout' => (int) env('SUPPORT_SERVICE_TIMEOUT', 15),
        'internal_service_key' => env('AUTH_INTERNAL_SERVICE_KEY'),
    ],

    'internal_service_key' => env('AUTH_INTERNAL_SERVICE_KEY', env('INTERNAL_SERVICE_KEY')),

    'notification' => [
        'service_name' => env('NOTIFICATION_SERVICE_NAME', 'notification-service'),
        'consul_addr' => env('CONSUL_HTTP_ADDR', 'http://127.0.0.1:8500'),
        'fallback_url' => env('NOTIFICATION_SERVICE_FALLBACK_URL', 'http://172.17.0.1:3017'),
        'prefer_fallback' => filter_var(env('NOTIFICATION_SERVICE_PREFER_FALLBACK', true), FILTER_VALIDATE_BOOLEAN),
        'enabled' => filter_var(env('NOTIFICATION_SERVICE_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'timeout' => (int) env('NOTIFICATION_SERVICE_TIMEOUT', 15),
        // PDF-bearing result.approved payloads need more headroom than small events.
        'timeout_with_pdf' => (int) env('NOTIFICATION_SERVICE_TIMEOUT_WITH_PDF', 60),
        'internal_service_key' => env('AUTH_INTERNAL_SERVICE_KEY'),
    ],

    // Backward compatibility alias (identity login — not student-service)
    'student_auth' => [
        'service_name' => env('AUTH_SERVICE_NAME', 'identity-service'),
        'consul_addr' => env('CONSUL_HTTP_ADDR', 'http://127.0.0.1:8500'),
        'fallback_url' => env('AUTH_SERVICE_FALLBACK_URL', 'http://172.17.0.1:3001'),
        'timeout' => (int) env('AUTH_SERVICE_TIMEOUT', 15),
        'jwt_secret' => env('AUTH_JWT_SECRET'),
        'internal_service_key' => env('AUTH_INTERNAL_SERVICE_KEY'),
    ],

];
