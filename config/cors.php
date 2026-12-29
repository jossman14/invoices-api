<?php

return [
    'paths' => ['api/*'],
    'allowed_methods' => ['*'],
    // Autentikasi memakai header Authorization (bukan cookie), jadi kredensial lintas origin tidak diizinkan.
    'allowed_origins' => ['*'],
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['*'],
    'exposed_headers' => ['Link', 'X-Total-Count', 'X-Page', 'X-Per-Page'],
    'max_age' => 0,
    'supports_credentials' => false,
];
