<?php

return [

    'path' => storage_path('app/heartbeat.json'),

    'stale_minutes' => 5,

    'sources' => [
        'scheduler',
        'queue',
    ],

];
