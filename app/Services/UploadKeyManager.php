<?php

namespace App\Services;

use App\Models\Setting;
use InvalidArgumentException;
use RuntimeException;

class UploadKeyManager
{
    /**
     * @return array{previous: ?string, current: string}
     */
    public function rotate(): array
    {
        $previous = Setting::get(config('uploads.active_key_setting'));
        $current = $this->create();

        Setting::set(config('uploads.active_key_setting'), $current, 'uploads');

        return [
            'previous' => is_string($previous) && $previous !== '' ? $previous : null,
            'current' => $current,
        ];
    }

    public function activeKeyId(): string
    {
        $id = Setting::get(config('uploads.active_key_setting'));

        if (! is_string($id) || $id === '') {
            return $this->rotate()['current'];
        }

        $this->key($id);

        return $id;
    }

    public function create(): string
    {
        do {
            $id = bin2hex(random_bytes(8));
            $path = $this->path($id);
        } while (is_file($path));

        $directory = dirname($path);

        if (! is_dir($directory) && ! mkdir($directory, 0700, true) && ! is_dir($directory)) {
            throw new RuntimeException('Direktori kunci upload tidak dapat dibuat.');
        }

        $key = random_bytes((int) config('uploads.key_size'));

        if (file_put_contents($path, $key, LOCK_EX) !== strlen($key)) {
            throw new RuntimeException('Kunci upload tidak dapat disimpan.');
        }

        @chmod($path, 0600);

        return $id;
    }

    public function key(string $id): string
    {
        $this->assertValidId($id);

        $path = $this->path($id);

        if (! is_file($path)) {
            throw new RuntimeException('Kunci upload tidak ditemukan.');
        }

        $key = file_get_contents($path);

        if ($key === false || strlen($key) !== (int) config('uploads.key_size')) {
            throw new RuntimeException('Kunci upload tidak valid.');
        }

        return $key;
    }

    public function path(string $id): string
    {
        return rtrim(config('uploads.keys_path'), DIRECTORY_SEPARATOR)
            .DIRECTORY_SEPARATOR
            .$id
            .'.key';
    }

    protected function assertValidId(string $id): void
    {
        if (! preg_match('/^[a-f0-9]{16}$/', $id)) {
            throw new InvalidArgumentException('ID kunci upload tidak valid.');
        }
    }
}
