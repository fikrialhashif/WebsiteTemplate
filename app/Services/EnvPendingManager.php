<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use RuntimeException;
use Throwable;

class EnvPendingManager
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function create(array $payload): void
    {
        if ($this->exists()) {
            throw new RuntimeException('Masih ada perubahan environment yang menunggu konfirmasi.');
        }

        $payload['created_at'] ??= now()->toIso8601String();
        $payload['expires_at'] ??= now()
            ->addMinutes((int) config('env_editor.pending_ttl_minutes'))
            ->toIso8601String();

        $this->write($payload);
    }

    /**
     * @return array<string, mixed>
     */
    public function get(): array
    {
        if (! $this->exists()) {
            throw new RuntimeException('Tidak ada perubahan environment yang menunggu konfirmasi.');
        }

        try {
            $payload = json_decode(Crypt::decryptString((string) file_get_contents($this->path())), true);
        } catch (Throwable) {
            throw new RuntimeException('Data perubahan environment tidak dapat dibaca.');
        }

        if (! is_array($payload)) {
            throw new RuntimeException('Data perubahan environment tidak valid.');
        }

        return $payload;
    }

    public function exists(): bool
    {
        return is_file($this->path());
    }

    public function isExpired(): bool
    {
        if (! $this->exists()) {
            return false;
        }

        $pending = $this->get();
        $expiresAt = $pending['expires_at'] ?? null;

        if (! is_string($expiresAt)) {
            return true;
        }

        return Carbon::parse($expiresAt)->isPast();
    }

    public function clear(): void
    {
        if ($this->exists()) {
            @unlink($this->path());
        }
    }

    public function path(): string
    {
        return (string) config('env_editor.pending_path');
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function write(array $payload): void
    {
        $path = $this->path();
        $directory = dirname($path);

        if (! is_dir($directory) && ! mkdir($directory, 0700, true) && ! is_dir($directory)) {
            throw new RuntimeException('Direktori pending environment tidak dapat dibuat.');
        }

        $encrypted = Crypt::encryptString(json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        if (file_put_contents($path, $encrypted, LOCK_EX) === false) {
            throw new RuntimeException('Data pending environment tidak dapat disimpan.');
        }

        @chmod($path, 0600);
    }
}
