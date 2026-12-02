<?php

namespace App\Services;

use Symfony\Component\Process\Process;
use Throwable;

class EnvReloadService
{
    /**
     * @return array{subprocess: bool, warning: ?string, cache_deleted: bool}
     */
    public function reload(): array
    {
        $cacheDeleted = $this->clearConfigCache();
        $php = (string) config('env_editor.php_path');

        if (! is_file($php) || ! is_executable($php)) {
            return [
                'subprocess' => false,
                'warning' => 'PHP CLI tidak tersedia. Cache konfigurasi dihapus tanpa menjalankan subprocess.',
                'cache_deleted' => $cacheDeleted,
            ];
        }

        try {
            $process = new Process([$php, 'artisan', 'config:clear'], base_path());
            $process->setTimeout(15);
            $process->run();

            if (! $process->isSuccessful()) {
                return [
                    'subprocess' => false,
                    'warning' => 'config:clear gagal dijalankan. Cache konfigurasi sudah dihapus; muat ulang proses server.',
                    'cache_deleted' => $cacheDeleted,
                ];
            }

            return [
                'subprocess' => true,
                'warning' => null,
                'cache_deleted' => $cacheDeleted,
            ];
        } catch (Throwable) {
            return [
                'subprocess' => false,
                'warning' => 'Subprocess PHP tidak dapat dijalankan. Cache konfigurasi sudah dihapus; muat ulang proses server.',
                'cache_deleted' => $cacheDeleted,
            ];
        }
    }

    public function clearConfigCache(): bool
    {
        $path = (string) config('env_editor.config_cache_path');

        if (is_file($path)) {
            @unlink($path);

            return true;
        }

        return false;
    }
}
