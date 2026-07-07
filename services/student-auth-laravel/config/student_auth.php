<?php

return [
    'service_name' => env('SERVICE_NAME', 'student-auth'),
    'service_version' => env('SERVICE_VERSION', '1.0.0'),
    'service_address' => env('SERVICE_ADDRESS', '127.0.0.1'),
    'port' => (int) env('PORT', 3001),

    'jwt_secret' => env('JWT_SECRET'),
    'jwt_issuer' => env('JWT_ISSUER', 'oems-student-auth'),
    'jwt_expires_in' => (int) env('JWT_EXPIRES_IN', 3600),

    'consul_host' => env('CONSUL_HOST', '127.0.0.1'),
    'consul_port' => (int) env('CONSUL_PORT', 8500),
    'consul_register' => filter_var(env('CONSUL_REGISTER', true), FILTER_VALIDATE_BOOLEAN),

    // Must match monolith AUTH_INTERNAL_SERVICE_KEY
    'internal_service_key' => env('INTERNAL_SERVICE_KEY'),
];
