<?php

namespace App\Services;

use Dotenv\Dotenv;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class EnvFileService
{
    public function path(): string
    {
        return (string) config('env_editor.path');
    }

    public function read(): string
    {
        if (! is_file($this->path())) {
            return '';
        }

        $content = file_get_contents($this->path());

        if ($content === false) {
            throw new RuntimeException('File environment tidak dapat dibaca.');
        }

        return $content;
    }

    public function hash(?string $content = null): string
    {
        return hash('sha256', $content ?? $this->read());
    }

    /**
     * @return array<string, string>
     */
    public function values(?string $content = null): array
    {
        try {
            return Dotenv::parse($content ?? $this->read());
        } catch (Throwable) {
            throw new RuntimeException('Format file environment tidak valid.');
        }
    }

    /**
     * @return list<string>
     */
    public function allowedKeys(): array
    {
        return array_values(config('env_editor.allowlist', []));
    }

    /**
     * @return list<string>
     */
    public function lockedKeys(): array
    {
        return array_values(config('env_editor.locked', []));
    }

    public function isAllowed(string $key): bool
    {
        return in_array($key, $this->allowedKeys(), true);
    }

    /**
     * @param  array<string, string|null>  $changes
     * @return list<string>
     */
    public function update(array $changes, ?string $expectedHash = null, bool $delete = false): array
    {
        foreach ($changes as $key => $value) {
            if (! $this->isAllowed($key)) {
                throw new InvalidArgumentException("Key {$key} tidak boleh diubah melalui editor.");
            }

            if ($value !== null) {
                $this->assertSafeValue($value);
            }
        }

        $content = $this->read();
        $oldValues = $this->values($content);
        $lines = preg_split('/\r\n|\n|\r/', $content) ?: [];
        $changed = [];

        foreach ($changes as $key => $value) {
            $line = $this->formatLine($key, $delete ? null : $value);

            if ($line === null) {
                $lines = $this->removeKey($lines, $key);
            } else {
                $lines = $this->replaceKey($lines, $key, $line);
            }

            $old = $oldValues[$key] ?? null;
            $new = $delete ? null : $value;

            if ($old !== $new) {
                $changed[] = $key;
            }
        }

        $newContent = rtrim(implode(PHP_EOL, $lines), "\r\n").PHP_EOL;

        $this->write($newContent, $expectedHash);

        $parsed = $this->values($newContent);

        foreach ($changes as $key => $value) {
            $expected = $delete ? null : $value;

            if (($parsed[$key] ?? null) !== $expected) {
                throw new RuntimeException("Nilai {$key} gagal ditulis ke file environment.");
            }
        }

        return $changed;
    }

    public function write(string $content, ?string $expectedHash = null): void
    {
        $path = $this->path();
        $directory = dirname($path);

        if (! is_dir($directory) && ! mkdir($directory, 0700, true) && ! is_dir($directory)) {
            throw new RuntimeException('Direktori file environment tidak dapat dibuat.');
        }

        // Kunci terpisah agar file bisa diganti lewat rename; tanpa izin tulis direktori, jatuh ke tulis di tempat.
        $lock = @fopen($path.'.lock', 'c');

        if ($lock === false) {
            $this->writeInPlace($path, $content, $expectedHash);

            return;
        }

        try {
            if (! flock($lock, LOCK_EX)) {
                throw new RuntimeException('File environment sedang digunakan.');
            }

            if ($expectedHash !== null && ! hash_equals($expectedHash, $this->hash())) {
                throw new RuntimeException('File environment telah berubah. Muat ulang halaman.');
            }

            $temporary = $path.'.tmp-'.bin2hex(random_bytes(4));

            try {
                if (file_put_contents($temporary, $content, LOCK_EX) !== strlen($content)) {
                    throw new RuntimeException('File environment tidak dapat disimpan.');
                }

                @chmod($temporary, 0600);

                if (! rename($temporary, $path)) {
                    throw new RuntimeException('File environment tidak dapat disimpan.');
                }
            } catch (Throwable $exception) {
                @unlink($temporary);

                throw $exception;
            }
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    // shortcut: tulis di tempat tidak atomik (crash di tengah bisa mengosongkan file), dipakai hanya bila direktori tidak writable; upgrade dengan memberi izin tulis direktori.
    private function writeInPlace(string $path, string $content, ?string $expectedHash): void
    {
        $handle = fopen($path, 'c+b');

        if ($handle === false) {
            throw new RuntimeException('File environment tidak dapat dibuka.');
        }

        try {
            if (! flock($handle, LOCK_EX)) {
                throw new RuntimeException('File environment sedang digunakan.');
            }

            rewind($handle);
            $current = stream_get_contents($handle);

            if ($current === false) {
                throw new RuntimeException('File environment tidak dapat dibaca.');
            }

            if ($expectedHash !== null && ! hash_equals($expectedHash, hash('sha256', $current))) {
                throw new RuntimeException('File environment telah berubah. Muat ulang halaman.');
            }

            rewind($handle);

            if (! ftruncate($handle, 0) || fwrite($handle, $content) !== strlen($content) || ! fflush($handle)) {
                throw new RuntimeException('File environment tidak dapat disimpan.');
            }
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }

        @chmod($path, 0600);
    }

    /**
     * @param  list<string>  $lines
     * @return list<string>
     */
    private function replaceKey(array $lines, string $key, string $newLine): array
    {
        $replaced = false;

        foreach ($lines as $index => $line) {
            if ($this->lineKey($line) === $key) {
                $lines[$index] = $newLine;
                $replaced = true;
            }
        }

        if (! $replaced) {
            while ($lines !== [] && end($lines) === '') {
                array_pop($lines);
            }

            $lines[] = $newLine;
        }

        return array_values($lines);
    }

    /**
     * @param  list<string>  $lines
     * @return list<string>
     */
    private function removeKey(array $lines, string $key): array
    {
        return array_values(array_filter(
            $lines,
            fn (string $line): bool => $this->lineKey($line) !== $key,
        ));
    }

    private function lineKey(string $line): ?string
    {
        if (! preg_match('/^\s*(?:export\s+)?([A-Za-z_][A-Za-z0-9_]*)\s*=/', $line, $matches)) {
            return null;
        }

        return $matches[1];
    }

    private function formatLine(string $key, ?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return $key.'='.$this->quote($value);
    }

    private function quote(string $value): string
    {
        if ($value !== '' && preg_match('/^[A-Za-z0-9_.:\/@-]+$/', $value)) {
            return $value;
        }

        return '"'.str_replace(
            ['\\', '"', '$'],
            ['\\\\', '\\"', '\\$'],
            $value,
        ).'"';
    }

    private function assertSafeValue(string $value): void
    {
        if (str_contains($value, "\0") || preg_match('/[\r\n]/', $value)) {
            throw new InvalidArgumentException('Nilai environment tidak boleh berisi baris baru.');
        }

        if (preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $value)) {
            throw new InvalidArgumentException('Nilai environment mengandung karakter kontrol.');
        }
    }
}
