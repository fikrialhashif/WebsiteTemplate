<?php

namespace App\Console\Commands;

use App\Services\EnvBackupService;
use App\Support\EnvAuditLogger;
use Dotenv\Dotenv;
use Illuminate\Console\Command;
use Throwable;

class EnvRestoreCommand extends Command
{
    protected $signature = 'env:restore
        {filename? : Nama file backup environment}
        {--force-key-change : Izinkan restore backup dengan APP_KEY berbeda}
        {--no-backup : Lewati pembuatan backup .env saat ini}';

    protected $description = 'Restore file .env dari backup terenkripsi';

    public function handle(EnvBackupService $backups, EnvAuditLogger $audit): int
    {
        $filename = $this->argument('filename');

        if (! is_string($filename) || $filename === '') {
            $files = glob($backups->directory().DIRECTORY_SEPARATOR.'*.enc') ?: [];
            rsort($files);

            if ($files === []) {
                $this->components->error('Tidak ada backup environment.');

                return self::FAILURE;
            }

            $this->table(['File backup'], array_map(fn (string $file): array => [basename($file)], $files));
            $this->line('Jalankan: php artisan env:restore <filename>');

            return self::FAILURE;
        }

        if (app()->environment('production')) {
            $env = $this->ask('Ketik nama environment saat ini untuk konfirmasi restore');
            $confirmedFile = $this->ask('Ketik nama file backup untuk konfirmasi restore');

            if ($env !== app()->environment() || $confirmedFile !== $filename) {
                $this->components->error('Konfirmasi restore tidak cocok.');

                return self::FAILURE;
            }
        }

        try {
            $beforeValues = $this->values();

            if (! $this->option('no-backup')) {
                $backups->create('pre-restore', record: false);
            }

            $backups->restore($filename, (bool) $this->option('force-key-change'));
            $this->clearConfigCache();

            $afterValues = $this->values();
            $changedKeys = collect(array_keys($beforeValues + $afterValues))
                ->filter(fn (string $key): bool => ($beforeValues[$key] ?? null) !== ($afterValues[$key] ?? null))
                ->values()
                ->all();

            $audit->log('env.restored', [
                'filename' => $filename,
                'changed_keys' => $changedKeys,
                'force_key_change' => (bool) $this->option('force-key-change'),
            ], database: false);

            $this->components->info('Backup environment berhasil direstore.');

            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }
    }

    /**
     * @return array<string, string>
     */
    private function values(): array
    {
        $path = (string) config('env_editor.path');

        if (! is_file($path)) {
            return [];
        }

        try {
            return Dotenv::parse((string) file_get_contents($path));
        } catch (Throwable) {
            return [];
        }
    }

    private function clearConfigCache(): void
    {
        $path = base_path('bootstrap/cache/config.php');

        if (is_file($path)) {
            @unlink($path);
        }
    }
}
