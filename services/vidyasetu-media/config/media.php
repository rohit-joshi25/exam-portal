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

    'log_requests' => filter_var(env('LOG_REQUESTS', true), FILTER_VALIDATE_BOOLEAN),
    'log_request_body' => filter_var(env('LOG_REQUEST_BODY', false), FILTER_VALIDATE_BOOLEAN),

    'default_disk' => env('FILESYSTEM_DISK', 'local'),
    'public_disk' => env('MEDIA_PUBLIC_DISK', env('FILESYSTEM_DISK', 'local')),
    'private_disk' => env('MEDIA_PRIVATE_DISK', env('FILESYSTEM_DISK', 'local')),
    'presign_upload_ttl_minutes' => (int) env('MEDIA_PRESIGN_UPLOAD_TTL', 15),
    'presign_download_ttl_minutes' => (int) env('MEDIA_PRESIGN_DOWNLOAD_TTL', 15),

    // Absolute ceiling; per-purpose / per-mime limits below take precedence when set.
    'max_upload_bytes' => (int) env('MEDIA_MAX_UPLOAD_BYTES', 104_857_600),
    'retention_prune_enabled' => filter_var(env('MEDIA_RETENTION_PRUNE_ENABLED', true), FILTER_VALIDATE_BOOLEAN),

    'max_bytes_by_purpose' => [
        'violation_snapshot' => (int) env('MEDIA_MAX_BYTES_VIOLATION_SNAPSHOT', 1_500_000),
        'student_photo' => (int) env('MEDIA_MAX_BYTES_STUDENT_PHOTO', 5_242_880),
        'staff_photo' => (int) env('MEDIA_MAX_BYTES_STAFF_PHOTO', 5_242_880),
        'school_logo' => (int) env('MEDIA_MAX_BYTES_SCHOOL_LOGO', 2_097_152),
        'elearning_pdf' => (int) env('MEDIA_MAX_BYTES_ELEARNING_PDF', 20_971_520),
        'elearning_video' => (int) env('MEDIA_MAX_BYTES_ELEARNING_VIDEO', 104_857_600),
        'notification_sound' => (int) env('MEDIA_MAX_BYTES_NOTIFICATION_SOUND', 2_097_152),
        'student_notification_sound' => (int) env('MEDIA_MAX_BYTES_NOTIFICATION_SOUND', 2_097_152),
        'platform_notification_sound' => (int) env('MEDIA_MAX_BYTES_NOTIFICATION_SOUND', 2_097_152),
        'platform_system' => (int) env('MEDIA_MAX_BYTES_PLATFORM_SYSTEM', 2_097_152),
        'bulk_import' => (int) env('MEDIA_MAX_BYTES_BULK_IMPORT', 52_428_800),
        'support_attachment' => (int) env('MEDIA_MAX_BYTES_SUPPORT_ATTACHMENT', 4_194_304),
        'question_image' => (int) env('MEDIA_MAX_BYTES_QUESTION_IMAGE', 5_242_880),
    ],

    // Exact mime or trailing "/" prefix (e.g. image/).
    'max_bytes_by_mime' => [
        'image/' => 5_242_880,
        'image/x-icon' => 1_048_576,
        'image/vnd.microsoft.icon' => 1_048_576,
        'application/pdf' => 20_971_520,
        'video/' => 104_857_600,
        'audio/' => 5_242_880,
        'text/csv' => 20_971_520,
        'application/vnd.ms-excel' => 20_971_520,
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 20_971_520,
    ],

    'allowed_mimes' => [
        'image/jpeg',
        'image/jpg',
        'image/png',
        'image/webp',
        'image/x-icon',
        'image/vnd.microsoft.icon',
        'application/pdf',
        'text/csv',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'video/mp4',
        'video/webm',
        'audio/mpeg',
        'audio/mp3',
        'audio/wav',
        'audio/x-wav',
        'audio/ogg',
    ],

    // Prefer CloudFront signed URLs for GET delivery when configured (bucket stays private).
    'cloudfront' => [
        'enabled' => filter_var(env('CLOUDFRONT_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
        'domain' => env('CLOUDFRONT_DOMAIN'),
        'key_pair_id' => env('CLOUDFRONT_KEY_PAIR_ID'),
        'private_key' => env('CLOUDFRONT_PRIVATE_KEY'),
        'private_key_path' => env('CLOUDFRONT_PRIVATE_KEY_PATH'),
    ],

    // Optional post-store hook URL (e.g. notify scanner). Primary scan path remains S3 event → Lambda.
    'virus_scan_hook_url' => env('MEDIA_VIRUS_SCAN_HOOK_URL'),
];
