<?php

use App\Jobs\HeartbeatJob;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('db:backup --scheduled')
    ->dailyAt((string) config('backup.daily_at'))
    ->timezone((string) config('backup.timezone'))
    ->withoutOverlapping();

Schedule::command('env:rollback-pending')
    ->everyMinute()
    ->withoutOverlapping();

Schedule::command('app:heartbeat')
    ->everyMinute()
    ->withoutOverlapping();

Schedule::job(new HeartbeatJob)
    ->everyMinute()
    ->withoutOverlapping();
