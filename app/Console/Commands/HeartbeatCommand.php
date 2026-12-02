<?php

namespace App\Console\Commands;

use App\Services\HeartbeatService;
use Illuminate\Console\Command;
use Throwable;

class HeartbeatCommand extends Command
{
    protected $signature = 'app:heartbeat
        {--source=scheduler : Sumber heartbeat (scheduler atau queue)}
        {--status : Tampilkan status heartbeat}';

    protected $description = 'Catat atau tampilkan heartbeat aplikasi berbasis file';

    public function handle(HeartbeatService $heartbeat): int
    {
        if ($this->option('status')) {
            $rows = [];

            foreach ($heartbeat->snapshot() as $source => $status) {
                $rows[] = [
                    $source,
                    $status['fresh'] ? 'fresh' : 'stale',
                    $status['last_seen']?->format('d M Y H:i:s') ?? '-',
                    $status['age_seconds'] === null ? '-' : $status['age_seconds'].' detik',
                ];
            }

            $this->table(['Sumber', 'Status', 'Terakhir', 'Usia'], $rows);

            return self::SUCCESS;
        }

        $source = (string) $this->option('source');

        try {
            $beat = $heartbeat->beat($source);
        } catch (Throwable $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->components->info("Heartbeat {$source} dicatat pada {$beat['at']}.");

        return self::SUCCESS;
    }
}
