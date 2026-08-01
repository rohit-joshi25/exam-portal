<?php

$useS3 = env('FILESYSTEM_DISK', 'local') === 's3';

$s3Disk = [
    'driver' => 's3',
    'key' => env('AWS_ACCESS_KEY_ID'),
    'secret' => env('AWS_SECRET_ACCESS_KEY'),
    'region' => env('AWS_DEFAULT_REGION', env('AWS_REGION', 'ap-south-1')),
    'bucket' => env('AWS_BUCKET', env('S3_BUCKET')),
    'url' => env('AWS_URL'),
    'endpoint' => env('AWS_ENDPOINT'),
    'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
    'throw' => false,
    'report' => false,
];

return [

    'default' => env('FILESYSTEM_DISK', 'local'),

    'disks' => [

        'local' => $useS3 ? array_merge($s3Disk, [
            'root' => 'private',
        ]) : [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => true,
            'throw' => false,
            'report' => false,
        ],

        'public' => $useS3 ? $s3Disk : [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => env('APP_URL').'/storage',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        's3' => $s3Disk,

    ],

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];
