<?php

return [

    'url_timeout' => 4,

    // Dibaca lewat config agar tetap benar saat config:cache aktif.
    'default_superadmin_email' => env('SUPERADMIN_EMAIL', 'superadmin@example.com'),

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
        'gd',
    ],

    'php_min_version' => '8.3.0',

    'manual_items' => [
        [
            'key' => 'manual.mail',
            'label' => 'Email uji berhasil dikirim',
            'group' => 'Operasional',
            'description' => 'Kirim email uji dari server production/staging ke akun yang dikendalikan.',
        ],
        [
            'key' => 'manual.restore',
            'label' => 'Restore backup diuji',
            'group' => 'Data & Backup',
            'description' => 'Restore backup terbaru ke database uji dan verifikasi data utama.',
        ],
        [
            'key' => 'manual.rollback',
            'label' => 'Rollback deploy diuji',
            'group' => 'Operasional',
            'description' => 'Pastikan prosedur rollback aplikasi dan database sudah dipahami.',
        ],
    ],

];
