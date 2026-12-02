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
            'label' => 'Pemulihan cadangan diuji',
            'group' => 'Data & Backup',
            'description' => 'Pemulihan cadangan terbaru ke basis data uji dan verifikasi data utama.',
        ],
        [
            'key' => 'manual.rollback',
            'label' => 'Pembatalan rilis diuji',
            'group' => 'Operasional',
            'description' => 'Pastikan prosedur pembatalan aplikasi dan basis data sudah dipahami.',
        ],
    ],

];
