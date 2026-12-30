<?php

// Bawaan framework memakai penyimpanan "database" yang butuh tabel tambahan.
// CACHE_DRIVER adalah nama variabel pada pemasangan lama.
return [
    'default' => env('CACHE_STORE', env('CACHE_DRIVER', 'file')),
];
