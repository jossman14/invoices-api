<?php

// Hanya token API. Tidak ada autentikasi SPA berbasis sesi atau cookie.
return [
    'stateful' => [],
    'guard' => [],
    'routes' => false,
    'expiration' => null,
];
