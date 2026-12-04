<?php

namespace App\Services;

use App\Models\Backup;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class BackupService
{
    private const TRIGGERS = ['manual', 'scheduled', 'pre-restore'];

    private const STATUSES = ['pending', 'success', 'failed'];

    public function __construct(
        private readonly DatabaseDumper $dumper,
        private readonly BackupArchiveService $archives,
        private readonly BackupMetadataService $metadata,
    ) {}

    public function create(string $trigger = 'manual', ?User $actor = null, string $method = 'auto'): Backup
    {
        $backup = $this->createPending($trigger, $actor);

        return $this->process($backup, $actor, $method);
    }

    public function createPending(string $trigger = 'manual', ?User $actor = null): Backup
    {
        if (! in_array($trigger, self::TRIGGERS, true)) {
            throw new RuntimeException('Jenis cadangan tidak dikenal.');
        }

        return Backup::query()->create([
            'filename' => $this->filename($trigger),
            'disk' => (string) config('backup.disk'),
            'encryption' => (string) config('backup.encryption'),
            'trigger_type' => $trigger,
            'created_by' => $actor?->id,
            'database_name' => DB::connection()->getDatabaseName(),
        ]);
    }

    public function process(Backup $backup, ?User $actor = null, string $method = 'auto'): Backup
    {
        if ($backup->status === 'success') {
            return $backup;
        }

        $trigger = $backup->trigger_type;
        $disk = $backup->disk;
        $filename = $backup->filename;
        $backup->forceFill(['status' => 'pending', 'error' => null])->save();

        $temporaryDirectory = Storage::disk($disk)->path('.tmp');
        File::ensureDirectoryExists($temporaryDirectory, 0700);
        $rawPath = tempnam($temporaryDirectory, 'backup-dump-');

        if ($rawPath === false) {
            $this->markFailed($backup, 'File dump sementara tidak dapat dibuat.', $actor);

            throw new RuntimeException('Berkas dump sementara tidak dapat dibuat.');
        }

        @chmod($rawPath, 0600);
        $archivePath = Storage::disk($disk)->path($filename);

        try {
            $dump = $this->dumper->dump($rawPath, $method);
            $archive = $this->archives->create($rawPath, $archivePath);
            $checksum = hash_file('sha256', $archivePath);

            if ($checksum === false) {
                throw new RuntimeException('Checksum cadangan tidak dapat dihitung.');
            }

            $size = filesize($archivePath);

            if ($size === false) {
                throw new RuntimeException('Ukuran cadangan tidak dapat dibaca.');
            }

            $backup->forceFill([
                'size' => $size,
                'method' => $dump['method'],
                'checksum' => $checksum,
                'content_hmac' => $archive['content_hmac'],
                'key_id' => $archive['key_id'],
                'status' => 'success',
                'error' => null,
                'database_name' => $dump['database_name'],
                'database_version' => $dump['database_version'],
                'migration_version' => $dump['migration_version'],
            ])->save();

            $this->metadata->write($filename, $this->metadataPayload($backup->fresh(), $archive, $checksum));

            Audit::log('backup.created', [
                'backup_id' => $backup->id,
                'filename' => $filename,
                'method' => $dump['method'],
                'trigger_type' => $trigger,
                'database_name' => $dump['database_name'],
                'size' => $size,
                'key_id' => $archive['key_id'],
                'actor' => $actor?->email ?? 'System',
            ], $actor);
        } catch (Throwable $exception) {
            @unlink($archivePath);
            $this->metadata->delete($filename);
            $this->markFailed($backup, $exception->getMessage(), $actor);

            throw $exception;
        } finally {
            @unlink($rawPath);
        }

        return $backup->fresh();
    }

    public function createPreRestore(?User $actor = null): Backup
    {
        return $this->create('pre-restore', $actor);
    }

    public function prune(): int
    {
        $retentionDays = (int) config('backup.retention_days');
        $minimumSuccessful = (int) config('backup.retention_min_successful');
        $preRestoreRetentionDays = (int) config('backup.pre_restore_retention_days');

        if ($retentionDays < 1 || $minimumSuccessful < 1 || $preRestoreRetentionDays < 1) {
            throw new RuntimeException('Nilai retensi cadangan tidak valid.');
        }

        $successful = Backup::query()->successful()->orderByDesc('created_at')->orderByDesc('id')->get();
        $keepIds = $successful->take($minimumSuccessful)->pluck('id')->all();
        $deleted = 0;

        foreach ($successful as $backup) {
            if (in_array($backup->id, $keepIds, true)) {
                continue;
            }

            $days = $backup->trigger_type === 'pre-restore'
                ? $preRestoreRetentionDays
                : $retentionDays;
            $cutoff = now()->subDays($days);

            if ($backup->created_at !== null && $backup->created_at->greaterThanOrEqualTo($cutoff)) {
                continue;
            }

            $this->deleteBackup($backup, 'retention');
            $deleted++;
        }

        return $deleted;
    }

    public function sync(): int
    {
        $disk = (string) config('backup.disk');
        $storage = Storage::disk($disk);
        $created = 0;

        foreach ($storage->allFiles() as $path) {
            if (str_contains($path, '/.tmp/') || str_starts_with($path, '.tmp/')) {
                continue;
            }

            if (! str_ends_with($path, '.sql.gz.enc')) {
                continue;
            }

            $filename = basename($path);

            if (Backup::query()->where('filename', $filename)->exists()) {
                continue;
            }

            $metadata = $this->readMetadata($filename);
            $size = $storage->size($path);
            $checksum = hash_file('sha256', $storage->path($path));
            $status = in_array($metadata['status'] ?? null, self::STATUSES, true)
                ? (string) $metadata['status']
                : ($metadata === null ? 'failed' : 'success');

            $backup = Backup::query()->create([
                'filename' => $filename,
                'disk' => $disk,
                'size' => $size,
                'method' => $metadata['method'] ?? null,
                'checksum' => $metadata['checksum'] ?? ($checksum === false ? null : $checksum),
                'content_hmac' => $metadata['content_hmac'] ?? null,
                'encryption' => $metadata['encryption'] ?? (string) config('backup.encryption'),
                'key_id' => $metadata['key_id'] ?? null,
                'trigger_type' => in_array($metadata['trigger_type'] ?? null, self::TRIGGERS, true)
                    ? (string) $metadata['trigger_type']
                    : 'manual',
                'status' => $status,
                'error' => $metadata === null ? 'Metadata backup tidak ditemukan.' : null,
                'database_name' => $metadata['database_name'] ?? null,
                'database_version' => $metadata['database_version'] ?? null,
                'migration_version' => $metadata['migration_version'] ?? null,
            ]);

            $backup->forceFill([
                'created_at' => $this->metadataDate($metadata, $storage->lastModified($path)),
            ])->save();
            $created++;
        }

        if ($created > 0) {
            Audit::log('backup.synced', ['count' => $created, 'actor' => 'System']);
        }

        return $created;
    }

    private function markFailed(Backup $backup, string $error, ?User $actor): void
    {
        $backup->forceFill([
            'status' => 'failed',
            'error' => Str::limit($error, 2000),
        ])->save();

        Audit::log('backup.failed', [
            'backup_id' => $backup->id,
            'filename' => $backup->filename,
            'error' => Str::limit($error, 500),
            'actor' => $actor?->email ?? 'System',
        ], $actor);
    }

    /**
     * @param  array{key_id: string, size: int, chunk_count: int, content_hmac: string}  $archive
     * @return array<string, mixed>
     */
    private function metadataPayload(Backup $backup, array $archive, string $checksum): array
    {
        return [
            'version' => 1,
            'filename' => $backup->filename,
            'disk' => $backup->disk,
            'size' => $backup->size,
            'method' => $backup->method,
            'checksum' => $checksum,
            'content_hmac' => $archive['content_hmac'],
            'encryption' => $backup->encryption,
            'key_id' => $archive['key_id'],
            'trigger_type' => $backup->trigger_type,
            'status' => $backup->status,
            'database_name' => $backup->database_name,
            'database_version' => $backup->database_version,
            'migration_version' => $backup->migration_version,
            'created_at' => $backup->created_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function readMetadata(string $filename): ?array
    {
        try {
            return $this->metadata->read($filename);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @param  array<string, mixed>|null  $metadata
     */
    private function metadataDate(?array $metadata, int $fallback): Carbon
    {
        $value = $metadata['created_at'] ?? null;

        if (is_string($value) && $value !== '') {
            try {
                return Carbon::parse($value);
            } catch (Throwable) {
                // Gunakan waktu file bila metadata tidak valid.
            }
        }

        return Carbon::createFromTimestamp($fallback);
    }

    private function deleteBackup(Backup $backup, string $reason): void
    {
        Storage::disk($backup->disk)->delete([
            $backup->filename,
            $this->metadata->path($backup->filename),
        ]);

        $backup->delete();

        Audit::log('backup.deleted', [
            'backup_id' => $backup->id,
            'filename' => $backup->filename,
            'reason' => $reason,
            'trigger_type' => $backup->trigger_type,
            'actor' => 'System',
        ]);
    }

    private function filename(string $trigger): string
    {
        return 'backup-'.now()->format('Ymd-His').'-'.$trigger.'-'.Str::lower(Str::random(6)).'.sql.gz.enc';
    }
}
