<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Portal UI cutover → vidyasetu-web (:3013)
    |--------------------------------------------------------------------------
    |
    | When true, matching monolith Blade routes redirect to WEB_URL.
    | Defaults false so local monolith UI keeps working until soak.
    |
    */
    'web_url' => rtrim((string) env('VIDYASETU_WEB_URL', 'http://127.0.0.1:3013'), '/'),
    'student_use_web' => filter_var(env('STUDENT_UI_USE_WEB', false), FILTER_VALIDATE_BOOLEAN),
    'admin_use_web' => filter_var(env('ADMIN_UI_USE_WEB', false), FILTER_VALIDATE_BOOLEAN),
    'superadmin_use_web' => filter_var(env('SUPERADMIN_UI_USE_WEB', false), FILTER_VALIDATE_BOOLEAN),
];
