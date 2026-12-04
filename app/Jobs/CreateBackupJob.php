<?php

namespace App\Jobs;

use App\Models\Backup;
use App\Models\User;
use App\Services\BackupService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class CreateBackupJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 3600;

    public function __construct(public int $backupId) {}

    public function handle(BackupService $backups): void
    {
        // Saat dijalankan langsung dari permintaan web, batas waktu PHP bawaan (30 detik) bisa terlalu pendek.
        @set_time_limit(0);

        $backup = Backup::query()->find($this->backupId);

        if ($backup === null) {
            return;
        }

        $actor = $backup->created_by === null
            ? null
            : User::query()->find($backup->created_by);

        $backups->process($backup, $actor);
        $backups->prune();
    }
}
