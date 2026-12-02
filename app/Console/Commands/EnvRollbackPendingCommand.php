<?php

namespace App\Console\Commands;

use App\Services\EnvBackupService;
use App\Services\EnvPendingManager;
use App\Services\EnvReloadService;
use App\Support\EnvAuditLogger;
use Illuminate\Console\Command;
use Throwable;

class EnvRollbackPendingCommand extends Command
{
    protected $signature = 'env:rollback-pending {--force : Rollback meskipun belum kedaluwarsa}';

    protected $description = 'Rollback perubahan .env yang tidak dikonfirmasi sebelum kedaluwarsa';

    public function handle(
        EnvPendingManager $pending,
        EnvBackupService $backups,
        EnvReloadService $reload,
        EnvAuditLogger $audit,
    ): int {
        if (! $pending->exists()) {
            $this->components->info('Tidak ada perubahan environment yang menunggu konfirmasi.');

            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $pending->isExpired()) {
            $this->components->info('Perubahan environment belum kedaluwarsa.');

            return self::SUCCESS;
        }

        try {
            $data = $pending->get();
            $filename = $data['before_backup'] ?? null;

            if (! is_string($filename) || $filename === '') {
                throw new \RuntimeException('Backup sebelum perubahan tidak tercatat.');
            }

            $backups->restore($filename, true);
            $pending->clear();
            $result = $reload->reload();

            $audit->log('env.rolled_back', [
                'filename' => $filename,
                'changed_keys' => $data['changed_keys'] ?? [],
                'reason' => $this->option('force') ? 'manual' : 'expired',
            ], isset($data['user_id']) ? (int) $data['user_id'] : null);

            if ($result['warning']) {
                $this->components->warn($result['warning']);
            }

            $this->components->info('Perubahan environment di-rollback dari '.$filename.'.');

            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }
    }
}
