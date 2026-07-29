<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Frontend BFF settings
    |--------------------------------------------------------------------------
    */

    'log_requests' => filter_var(env('LOG_REQUESTS', true), FILTER_VALIDATE_BOOLEAN),

];
