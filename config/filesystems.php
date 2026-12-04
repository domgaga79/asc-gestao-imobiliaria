<?php

return [
    'default' => 'local',
    'disks' => [
        'local' => [
            'driver' => 'local',
            'root' => env('ASC_PRIVATE_STORAGE', storage_path('app/private')),
            'visibility' => 'private',
            'throw' => true,
        ],
    ],
];
