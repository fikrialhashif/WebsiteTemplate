<?php

namespace App\Jobs;

use App\Services\HeartbeatService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class HeartbeatJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 30;

    public function handle(HeartbeatService $heartbeat): void
    {
        $heartbeat->beat('queue');
    }
}
