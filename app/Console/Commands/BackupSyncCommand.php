<?php

namespace App\Console\Commands;

use App\Services\BackupService;
use Illuminate\Console\Command;

class BackupSyncCommand extends Command
{
    protected $signature = 'db:backup:sync';

    protected $description = 'Mendaftarkan file backup yang ada di disk ke database.';

    public function handle(BackupService $backups): int
    {
        $count = $backups->sync();

        $this->components->info("{$count} backup baru didaftarkan.");

        return self::SUCCESS;
    }
}
