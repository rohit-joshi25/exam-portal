<?php

return [
    'enabled' => filter_var(env('LIVEKIT_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
    'url' => env('LIVEKIT_URL'),
    'api_key' => env('LIVEKIT_API_KEY'),
    'api_secret' => env('LIVEKIT_API_SECRET'),
    'token_ttl' => (int) env('LIVEKIT_TOKEN_TTL', 21600),
];
