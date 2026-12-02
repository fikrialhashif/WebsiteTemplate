<?php

return [

    'enabled' => (bool) env('ENV_EDITOR_ENABLED', false),

    'path' => env('ENV_EDITOR_PATH', base_path('.env')),

    'key_path' => storage_path('app/keys/envbackup.key'),

    'backup_path' => storage_path('app/env-backups'),

    'pending_path' => storage_path('app/env-editor/pending.json'),

    'log_path' => storage_path('logs/env-editor.log'),

    'backup_retention_days' => 30,

    'backup_min_keep' => 5,

    'pending_ttl_minutes' => 10,

    'php_path' => env('ENV_EDITOR_PHP_PATH', PHP_BINARY),

    'config_cache_path' => base_path('bootstrap/cache/config.php'),

    'db_test_timeout' => 5,

    'smtp_test_timeout' => 5,

    'allowlist' => [
        'APP_URL',
        'APP_DEBUG',
        'LOG_LEVEL',
        'SESSION_LIFETIME',
        'DB_HOST',
        'DB_PORT',
        'DB_DATABASE',
        'DB_USERNAME',
        'DB_PASSWORD',
        'MAIL_MAILER',
        'MAIL_SCHEME',
        'MAIL_URL',
        'MAIL_HOST',
        'MAIL_PORT',
        'MAIL_USERNAME',
        'MAIL_PASSWORD',
        'MAIL_FROM_ADDRESS',
        'MAIL_FROM_NAME',
        'MAIL_EHLO_DOMAIN',
        'MAIL_SENDMAIL_PATH',
        'MAIL_LOG_CHANNEL',
    ],

    'locked' => [
        'APP_ENV',
        'APP_KEY',
        'DB_CONNECTION',
        'SESSION_DRIVER',
        'QUEUE_CONNECTION',
        'CACHE_STORE',
    ],

    // Kunci opsional: bila dikosongkan di editor, barisnya dihapus (bukan ditulis sebagai KEY="").
    'blank_removes' => [
        'MAIL_URL',
        'MAIL_SCHEME',
        'MAIL_USERNAME',
        'MAIL_EHLO_DOMAIN',
        'MAIL_SENDMAIL_PATH',
        'MAIL_LOG_CHANNEL',
    ],

    'secret' => [
        'APP_KEY',
        'DB_PASSWORD',
        'MAIL_PASSWORD',
    ],

];
