<?php

return [

    'disk' => 'backups',

    'key_path' => storage_path('app/keys/backup.key'),

    'encryption' => 'key-file',

    'retention_days' => 7,

    'retention_min_successful' => 3,

    'pre_restore_retention_days' => 30,

    'daily_at' => '02:00',

    'timezone' => 'Asia/Jakarta',

    'batch_size' => 500,

    'mysqldump_path' => env('DB_MYSQLDUMP_PATH'),

    'restore_test_database' => 'website_template_restore_test',

    'dashboard_stale_days' => 2,

];
