<?php

namespace App\Console\Commands;

use App\Jobs\CreateBackupJob;
use App\Services\BackupService;
use Illuminate\Console\Command;

class BackupCommand extends Command
{
    protected $signature = 'db:backup
                            {--method=auto : Metode dump: auto, mysqldump, atau php}
                            {--scheduled : Tandai backup berasal dari jadwal}
                            {--queue : Kirim pembuatan backup ke antrean}';

    protected $description = 'Membuat backup database terenkripsi.';

    public function handle(BackupService $backups): int
    {
        $trigger = $this->option('scheduled') ? 'scheduled' : 'manual';
        $backup = $backups->createPending($trigger);

        if ($this->option('queue')) {
            CreateBackupJob::dispatch($backup->id);
            $this->components->info("Backup {$backup->filename} dikirim ke antrean.");

            return self::SUCCESS;
        }

        $backups->process($backup, null, (string) $this->option('method'));
        $deleted = $backups->prune();

        $this->components->info("Backup {$backup->filename} selesai.");
        $this->components->info("{$deleted} backup lama dihapus oleh retensi.");

        return self::SUCCESS;
    }
}
