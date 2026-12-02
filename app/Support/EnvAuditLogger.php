<?php

namespace App\Support;

use RuntimeException;

class EnvAuditLogger
{
    /**
     * @param  array<string, mixed>  $properties
     */
    public function log(string $event, array $properties = [], ?int $userId = null, bool $database = false): void
    {
        $payload = [
            'event' => $event,
            'properties' => $properties,
            'user_id' => $userId,
            'environment' => app()->environment(),
            'created_at' => now()->toIso8601String(),
        ];

        $path = (string) config('env_editor.log_path');
        $directory = dirname($path);

        if (! is_dir($directory) && ! mkdir($directory, 0700, true) && ! is_dir($directory)) {
            throw new RuntimeException('Direktori log environment tidak dapat dibuat.');
        }

        if (file_put_contents(
            $path,
            json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE).PHP_EOL,
            FILE_APPEND | LOCK_EX,
        ) === false) {
            throw new RuntimeException('Log environment tidak dapat disimpan.');
        }

        @chmod($path, 0600);

        if ($database) {
            try {
                Audit::log($event, $properties);
            } catch (\Throwable) {
                // File log above is the fallback when the database is unavailable.
            }
        }
    }
}
