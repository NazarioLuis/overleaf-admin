<?php

return [
    'base_url' => env('OVERLEAF_BASE_URL'),
    'read_only' => env('OVERLEAF_READ_ONLY', true),
    // Enable only after reviewing the installed source and deployment settings.
    'auth_verified' => env('OVERLEAF_LOCAL_AUTH_VERIFIED', false),
    'version' => env('OVERLEAF_VERSION', ''),
    'reviewed_version' => '6.3.4',
    'trusted_proxies' => array_filter(explode(',', env('TRUSTED_PROXIES', ''))),
];
