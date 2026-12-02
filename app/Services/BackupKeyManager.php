<?php

namespace App\Services;

use RuntimeException;

class BackupKeyManager
{
    public function key(): string
    {
        if (! is_file($this->path())) {
            if (! app()->environment(['local', 'testing'])) {
                throw new RuntimeException(
                    'Kunci cadangan belum dibuat. Jalankan php artisan backup:generate-key di lingkungan ini.',
                );
            }

            $this->create();
        }

        $key = file_get_contents($this->path());

        if ($key === false || strlen($key) !== 32) {
            throw new RuntimeException('Kunci cadangan tidak valid.');
        }

        return $key;
    }

    public function keyId(): string
    {
        return substr($this->fingerprint(), 0, 16);
    }

    public function fingerprint(): string
    {
        return hash('sha256', $this->key());
    }

    public function path(): string
    {
        return (string) config('backup.key_path');
    }

    public function create(): string
    {
        $path = $this->path();
        $directory = dirname($path);

        if (! is_dir($directory) && ! mkdir($directory, 0700, true) && ! is_dir($directory)) {
            throw new RuntimeException('Direktori kunci cadangan tidak dapat dibuat.');
        }

        $key = random_bytes(32);

        if (file_put_contents($path, $key, LOCK_EX) !== strlen($key)) {
            throw new RuntimeException('Kunci cadangan tidak dapat disimpan.');
        }

        @chmod($path, 0600);

        return $key;
    }
}
