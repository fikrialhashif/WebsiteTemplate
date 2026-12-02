<?php

return [

    'url_timeout' => 4,

    'production_urls' => [
        '/.env',
        '/.git/config',
        '/composer.json',
        '/artisan',
        '/storage/logs/laravel.log',
        '/storage/app/keys',
    ],

    'required_tables' => [
        'migrations',
        'users',
    ],

    'required_php_extensions' => [
        'openssl',
        'pdo',
        'mbstring',
    ],

];
