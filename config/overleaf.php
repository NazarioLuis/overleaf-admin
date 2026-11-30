<?php

return [
    'base_url' => env('OVERLEAF_BASE_URL'),
    'read_only' => env('OVERLEAF_READ_ONLY', true),
    // Enable only after reviewing the installed source and deployment settings.
    'auth_verified' => env('OVERLEAF_LOCAL_AUTH_VERIFIED', false),
    'version' => env('OVERLEAF_VERSION', ''),
    'reviewed_version' => '6.3.4',
    'trusted_proxies' => array_filter(explode(',', env('TRUSTED_PROXIES', ''))),
    'user_admin' => [
        'enabled' => env('OVERLEAF_USER_ADMIN_ENABLED', false),
        'host' => env('OVERLEAF_SSH_HOST', ''),
        'port' => (int) env('OVERLEAF_SSH_PORT', 22),
        'user' => env('OVERLEAF_SSH_USER', ''),
        'container' => env('OVERLEAF_SSH_CONTAINER', 'sharelatex'),
        'key' => env('OVERLEAF_SSH_KEY', storage_path('app/private/ssh/id_ed25519')),
        'known_hosts' => env('OVERLEAF_SSH_KNOWN_HOSTS', storage_path('app/private/ssh/known_hosts')),
    ],
];
