<?php

// Bawaan framework membuka rute /storage/{path} untuk disk lokal; API ini tidak memerlukannya.
return [
    'disks' => [
        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => false,
            'throw' => false,
            'report' => false,
        ],
    ],
];
