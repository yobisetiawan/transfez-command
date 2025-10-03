<?php

return [
    'url' => env('TRANSFEZ_API_URL'),
    'auth_key' => env('TRANSFEZ_AUTH_KEY'),
    'available_countries' => explode(',', env('TRANSFEZ_AVAILABLE_COUNTRIES')),
    'exclude_countries' => explode(',', env('TRANSFEZ_EXCLUDE_COUNTRIES'))
];
