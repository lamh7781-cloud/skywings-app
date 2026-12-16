<?php

return [
    'paths' => ['api/*'],
    'allowed_methods' => ['*'],
    'allowed_origins' => array_values(array_unique(array_merge(
        ['https://skywings-app-net.vercel.app'],
        array_map('trim', explode(',', env('FRONTEND_URLS', 'http://localhost:5173,http://127.0.0.1:5173'))),
    ))),
    'allowed_origins_patterns' => [
        '#^http://localhost(?::[0-9]+)?$#',
        '#^http://127\.0\.0\.1(?::[0-9]+)?$#',
    ],
    'allowed_headers' => ['Accept', 'Authorization', 'Content-Type', 'Origin', 'X-Requested-With'],
    'exposed_headers' => [],
    'max_age' => 600,
    'supports_credentials' => false,
];
