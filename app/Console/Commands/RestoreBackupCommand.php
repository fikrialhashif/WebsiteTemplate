<?php

namespace App\Console\Commands;

use App\Models\Backup;
use App\Services\BackupArchiveService;
use App\Services\BackupService;
use App\Services\DatabaseRestorer;
use App\Support\Audit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class RestoreBackupCommand extends Command
{
    protected $signature = 'db:restore
                            {filename? : Nama file backup yang akan direstore}
                            {--latest : Restore backup sukses terbaru}
                            {--database= : Database tujuan (hanya untuk pengujian)}
                            {--restore-method=auto : Metode restore: auto, mysql, atau pdo}';

    protected $description = 'Merestore database dari backup terenkripsi melalui CLI.';

    public function handle(
        BackupService $backups,
        BackupArchiveService $archives,
        DatabaseRestorer $restorer,
    ): int {
        $backup = $this->backup();
        $archivePath = Storage::disk($backup->disk)->path($backup->filename);

        if (! is_file($archivePath)) {
            throw new RuntimeException('File backup tidak ditemukan di disk.');
        }

        if ($backup->key_id === null || $backup->content_hmac === null) {
            throw new RuntimeException('Metadata enkripsi backup tidak lengkap.');
        }

        $targetDatabase = (string) ($this->option('database') ?: DB::connection()->getDatabaseName());
        $configuredDatabase = (string) DB::connection()->getDatabaseName();

        if ($targetDatabase !== $configuredDatabase) {
            if (! app()->environment('testing') || $targetDatabase !== (string) config('backup.restore_test_database')) {
                throw new RuntimeException('Restore hanya diizinkan ke database yang dikonfigurasi.');
            }
        }

        $checksum = hash_file('sha256', $archivePath);

        if ($checksum === false || $backup->checksum === null || ! hash_equals((string) $backup->checksum, $checksum)) {
            throw new RuntimeException('Checksum file backup tidak cocok.');
        }

        if (app()->environment('production')) {
            $this->components->warn("Restore akan menimpa database {$targetDatabase}.");
            $confirmation = $this->input->isInteractive() ? $this->ask('Ketik nama database untuk konfirmasi') : null;

            if ($confirmation !== $targetDatabase) {
                throw new RuntimeException('Konfirmasi nama database tidak cocok.');
            }
        }

        $appMigration = DB::table('migrations')->orderByDesc('id')->value('migration');
        $temporaryDirectory = Storage::disk($backup->disk)->path('.tmp');
        File::ensureDirectoryExists($temporaryDirectory, 0700);
        $sqlPath = tempnam($temporaryDirectory, 'restore-sql-');

        if ($sqlPath === false) {
            throw new RuntimeException('File SQL sementara tidak dapat dibuat.');
        }

        @chmod($sqlPath, 0600);
        $down = false;
        $preRestore = null;

        try {
            Artisan::call('down');
            $down = true;

            $preRestore = $backups->createPreRestore();
            $this->components->info("Backup pre-restore dibuat: {$preRestore->filename}");

            $archives->extract($archivePath, $sqlPath, (string) $backup->key_id, (string) $backup->content_hmac);
            $result = $restorer->restore($sqlPath, $targetDatabase, (string) $this->option('restore-method'));

            Audit::log('backup.restored', [
                'backup_id' => $backup->id,
                'filename' => $backup->filename,
                'database_name' => $targetDatabase,
                'restore_method' => $result['method'],
                'pre_restore_filename' => $preRestore->filename,
                'actor' => 'System',
            ]);

            $this->writeRestoreLog($backup, $targetDatabase, $result['method'], $preRestore);

            $this->components->info("Restore {$backup->filename} ke {$targetDatabase} selesai.");

            if ($appMigration !== null && $backup->migration_version !== null && $appMigration !== $backup->migration_version) {
                $this->components->warn(
                    "Backup memakai migrasi {$backup->migration_version}, kode saat ini {$appMigration}. Jalankan php artisan migrate.",
                );
            }
        } finally {
            @unlink($sqlPath);

            if ($down) {
                Artisan::call('up');
            }
        }

        return self::SUCCESS;
    }

    private function backup(): Backup
    {
        if ($this->option('latest')) {
            $backup = Backup::query()->successful()->orderByDesc('created_at')->orderByDesc('id')->first();
        } else {
            $filename = (string) $this->argument('filename');

            if ($filename === '' || str_contains($filename, '/') || str_contains($filename, '\\')) {
                throw new RuntimeException('Nama file backup tidak valid.');
            }

            $backup = Backup::query()->where('filename', $filename)->where('status', 'success')->first();
        }

        if ($backup === null) {
            throw new RuntimeException('Backup sukses tidak ditemukan.');
        }

        return $backup;
    }

    private function writeRestoreLog(Backup $backup, string $database, string $method, Backup $preRestore): void
    {
        $directory = storage_path('logs');
        File::ensureDirectoryExists($directory);

        File::append(
            $directory.DIRECTORY_SEPARATOR.'backup-restore.log',
            now()->toIso8601String()
            ." backup={$backup->filename} database={$database} method={$method} pre_restore={$preRestore->filename}"
            .PHP_EOL,
        );
    }
}
