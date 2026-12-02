<?php

namespace Tests\Feature;

use App\Jobs\CreateBackupJob;
use App\Models\Backup;
use App\Services\BackupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class BackupJobCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_job_processes_pending_backup_and_prunes(): void
    {
        $backup = Backup::query()->create([
            'filename' => 'backup-job.sql.gz.enc',
            'trigger_type' => 'manual',
        ]);
        $service = $this->mock(BackupService::class);
        $service->shouldReceive('process')
            ->once()
            ->withArgs(fn (Backup $processed, ?object $actor): bool => $processed->is($backup) && $actor === null)
            ->andReturn($backup);
        $service->shouldReceive('prune')->once()->andReturn(0);

        (new CreateBackupJob($backup->id))->handle($service);
    }

    public function test_job_ignores_missing_backup(): void
    {
        $service = $this->mock(BackupService::class);
        $service->shouldNotReceive('process');
        $service->shouldNotReceive('prune');

        (new CreateBackupJob(999999))->handle($service);
    }

    public function test_command_runs_backup_and_reports_retention(): void
    {
        $backup = Backup::query()->create([
            'filename' => 'backup-command.sql.gz.enc',
            'trigger_type' => 'scheduled',
        ]);
        $service = $this->mock(BackupService::class);
        $service->shouldReceive('createPending')->once()->with('scheduled')->andReturn($backup);
        $service->shouldReceive('process')->once()->withArgs(
            fn (Backup $processed, ?object $actor, string $method): bool => $processed->is($backup)
                && $actor === null
                && $method === 'php',
        )->andReturn($backup);
        $service->shouldReceive('prune')->once()->andReturn(2);

        $this->artisan('db:backup --scheduled --method=php')
            ->expectsOutputToContain('Backup backup-command.sql.gz.enc selesai.')
            ->expectsOutputToContain('2 backup lama dihapus oleh retensi.')
            ->assertSuccessful();
    }

    public function test_command_can_queue_backup(): void
    {
        Queue::fake();
        $backup = Backup::query()->create([
            'filename' => 'backup-queued.sql.gz.enc',
            'trigger_type' => 'manual',
        ]);
        $service = $this->mock(BackupService::class);
        $service->shouldReceive('createPending')->once()->with('manual')->andReturn($backup);
        $service->shouldNotReceive('process');

        $this->artisan('db:backup --queue')
            ->expectsOutputToContain('dikirim ke antrean.')
            ->assertSuccessful();

        Queue::assertPushed(CreateBackupJob::class, fn (CreateBackupJob $job): bool => $job->backupId === $backup->id);
    }

    public function test_daily_backup_is_scheduled_at_configured_time(): void
    {
        $this->artisan('schedule:list')
            ->expectsOutputToContain('db:backup --scheduled')
            ->assertSuccessful();
    }
}
