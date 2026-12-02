<?php

namespace App\Services;

use App\Models\EnvBackup;
use Illuminate\Support\Carbon;
use RuntimeException;
use Throwable;

class EnvBackupService
{
    public function __construct(
        private readonly EnvFileService $env,
        private readonly EnvKeyManager $keys,
        private readonly FileEncryptionService $encryption,
    ) {}

    /**
     * @return array{filename: string, environment: string, size: int, checksum: string, content_hmac: string, key_id: string, reason: string, created_at: string, last_known_good: bool}
     */
    public function create(
        string $reason = 'manual',
        ?int $userId = null,
        bool $lastKnownGood = false,
        bool $record = true,
    ): array {
        $content = $this->env->read();
        $directory = $this->directory();

        $filename = sprintf(
            'env-%s-%s-%s.enc',
            preg_replace('/[^A-Za-z0-9_-]/', '-', app()->environment()),
            now()->format('Ymd-His'),
            bin2hex(random_bytes(4)),
        );
        $path = $directory.DIRECTORY_SEPARATOR.$filename;
        $temporary = $directory.DIRECTORY_SEPARATOR.'.tmp-'.bin2hex(random_bytes(8));

        if (file_put_contents($temporary, $content, LOCK_EX) !== strlen($content)) {
            throw new RuntimeException('File environment sementara tidak dapat dibuat.');
        }

        try {
            @chmod($temporary, 0600);

            $encrypted = $this->encryption->encryptFileWithKey(
                $temporary,
                $path,
                $this->keys->keyId(),
                $this->keys->key(),
            );

            $metadata = [
                'filename' => $filename,
                'environment' => app()->environment(),
                'size' => strlen($content),
                'checksum' => hash('sha256', $content),
                'content_hmac' => $encrypted['content_hmac'],
                'key_id' => $encrypted['key_id'],
                'reason' => $reason,
                'created_at' => now()->toIso8601String(),
                'last_known_good' => $lastKnownGood,
            ];

            $this->writeMetadata($filename, $metadata);

            if ($record) {
                EnvBackup::query()->create([
                    'filename' => $filename,
                    'environment' => $metadata['environment'],
                    'size' => $metadata['size'],
                    'checksum' => $metadata['checksum'],
                    'key_id' => $metadata['key_id'],
                    'reason' => $reason,
                    'is_last_known_good' => $lastKnownGood,
                    'created_by' => $userId,
                ]);

                $this->prune();
            }

            return $metadata;
        } catch (Throwable $exception) {
            @unlink($path);
            @unlink($this->metadataPath($filename));

            throw $exception;
        } finally {
            @unlink($temporary);
        }
    }

    /**
     * @return array{filename: string, environment: string, size: int, checksum: string, content_hmac: string, key_id: string, reason: string, created_at: string, last_known_good: bool}
     */
    public function metadata(string $filename): array
    {
        $this->assertFilename($filename);
        $path = $this->metadataPath($filename);

        if (! is_file($path)) {
            throw new RuntimeException('Metadata backup environment tidak ditemukan.');
        }

        $metadata = json_decode((string) file_get_contents($path), true);

        if (! is_array($metadata)) {
            throw new RuntimeException('Metadata backup environment tidak valid.');
        }

        foreach (['size', 'checksum', 'content_hmac', 'key_id'] as $key) {
            if (! isset($metadata[$key])) {
                throw new RuntimeException('Metadata backup environment tidak lengkap.');
            }
        }

        return $metadata;
    }

    public function restore(string $filename, bool $forceKeyChange = false): void
    {
        $this->assertFilename($filename);
        $metadata = $this->metadata($filename);
        $source = $this->path($filename);

        if (! is_file($source)) {
            throw new RuntimeException('File backup environment tidak ditemukan.');
        }

        $temporary = $this->directory().DIRECTORY_SEPARATOR.'.restore-'.bin2hex(random_bytes(8));

        try {
            $this->encryption->decryptFileWithKey(
                $source,
                $temporary,
                (string) $metadata['key_id'],
                $this->keys->key(),
                (string) $metadata['content_hmac'],
            );

            $content = file_get_contents($temporary);

            if ($content === false || ! hash_equals((string) $metadata['checksum'], hash('sha256', $content))) {
                throw new RuntimeException('Checksum backup environment tidak cocok.');
            }

            $current = $this->env->values();
            $restored = $this->env->values($content);

            if (! $forceKeyChange
                && isset($current['APP_KEY'], $restored['APP_KEY'])
                && $current['APP_KEY'] !== $restored['APP_KEY']) {
                throw new RuntimeException('APP_KEY backup berbeda. Gunakan --force-key-change hanya jika disengaja.');
            }

            $this->env->write($content);
        } finally {
            @unlink($temporary);
        }
    }

    /**
     * @return array{filename: string, environment: string, size: int, checksum: string, content_hmac: string, key_id: string, reason: string, created_at: string, last_known_good: bool}
     */
    public function markLastKnownGood(string $filename, bool $record = true): array
    {
        $metadata = $this->metadata($filename);
        $metadata['last_known_good'] = true;
        $this->writeMetadata($filename, $metadata);

        if ($record) {
            EnvBackup::query()
                ->where('filename', $filename)
                ->update(['is_last_known_good' => true]);
        }

        return $metadata;
    }

    public function prune(): void
    {
        $files = glob($this->directory().DIRECTORY_SEPARATOR.'*.enc') ?: [];
        $items = [];

        foreach ($files as $file) {
            $filename = basename($file);

            try {
                $metadata = $this->metadata($filename);
            } catch (Throwable) {
                continue;
            }

            $items[] = [
                'filename' => $filename,
                'created_at' => Carbon::parse((string) ($metadata['created_at'] ?? 'now')),
                'last_known_good' => (bool) ($metadata['last_known_good'] ?? false),
            ];
        }

        usort($items, fn (array $a, array $b): int => $b['created_at']->timestamp <=> $a['created_at']->timestamp);

        $retentionDays = max(0, (int) config('env_editor.backup_retention_days'));
        $minKeep = max(1, (int) config('env_editor.backup_min_keep'));
        $regularKept = 0;

        foreach ($items as $item) {
            if ($item['last_known_good']) {
                continue;
            }

            if ($regularKept < $minKeep) {
                $regularKept++;

                continue;
            }

            if ($retentionDays > 0 && $item['created_at']->lt(now()->subDays($retentionDays))) {
                @unlink($this->path($item['filename']));
                @unlink($this->metadataPath($item['filename']));
                EnvBackup::query()->where('filename', $item['filename'])->delete();
            }
        }
    }

    public function path(string $filename): string
    {
        $this->assertFilename($filename);

        return $this->directory().DIRECTORY_SEPARATOR.$filename;
    }

    public function directory(): string
    {
        $directory = (string) config('env_editor.backup_path');

        if (! is_dir($directory) && ! mkdir($directory, 0700, true) && ! is_dir($directory)) {
            throw new RuntimeException('Direktori backup environment tidak dapat dibuat.');
        }

        return $directory;
    }

    private function metadataPath(string $filename): string
    {
        return $this->path($filename).'.json';
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    private function writeMetadata(string $filename, array $metadata): void
    {
        $path = $this->metadataPath($filename);

        if (file_put_contents(
            $path,
            json_encode($metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
            LOCK_EX,
        ) === false) {
            throw new RuntimeException('Metadata backup environment tidak dapat disimpan.');
        }

        @chmod($path, 0600);
    }

    private function assertFilename(string $filename): void
    {
        if (! preg_match('/^[A-Za-z0-9._-]+\.enc$/', $filename) || str_contains($filename, '..')) {
            throw new RuntimeException('Nama file backup environment tidak valid.');
        }
    }
}
