<?php

namespace Tests\Feature;

use App\Jobs\HeartbeatJob;
use App\Services\HeartbeatService;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\TestCase;

class HeartbeatTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'heartbeat-'.Str::uuid();
        File::ensureDirectoryExists($this->directory);
        config([
            'heartbeat.path' => $this->directory.DIRECTORY_SEPARATOR.'heartbeat.json',
            'heartbeat.stale_minutes' => 5,
        ]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->directory);

        parent::tearDown();
    }

    public function test_scheduler_heartbeat_becomes_stale_and_can_be_viewed(): void
    {
        // Waktu dibekukan agar age_seconds === 0 tidak bergantung pada pergantian detik.
        $this->freezeTime();

        $this->artisan('app:heartbeat')->assertSuccessful();

        $status = app(HeartbeatService::class)->status('scheduler');

        $this->assertTrue($status['fresh']);
        $this->assertFalse($status['stale']);
        $this->assertSame(0, $status['age_seconds']);

        $this->artisan('app:heartbeat', ['--status' => true])->assertSuccessful();

        $this->travel(6)->minutes();

        $status = app(HeartbeatService::class)->status('scheduler');

        $this->assertFalse($status['fresh']);
        $this->assertTrue($status['stale']);
        $this->assertGreaterThanOrEqual(360, $status['age_seconds']);
    }

    public function test_queue_heartbeat_is_written_by_job_and_missing_heartbeat_is_stale(): void
    {
        $heartbeat = app(HeartbeatService::class);

        $this->assertTrue($heartbeat->status('queue')['stale']);

        (new HeartbeatJob)->handle($heartbeat);

        $this->assertTrue($heartbeat->status('queue')['fresh']);
        $this->assertFalse($heartbeat->status('scheduler')['fresh']);
    }

    public function test_invalid_source_is_rejected_and_corrupt_file_recovers(): void
    {
        $this->artisan('app:heartbeat', ['--source' => 'invalid'])->assertFailed();

        File::put($this->directory.DIRECTORY_SEPARATOR.'heartbeat.json', '{bukan json');
        $this->assertTrue(app(HeartbeatService::class)->status('scheduler')['stale']);

        $this->artisan('app:heartbeat')->assertSuccessful();
        $this->assertTrue(app(HeartbeatService::class)->status('scheduler')['fresh']);
    }

    public function test_scheduler_runs_heartbeat_and_pending_env_rollback_every_minute(): void
    {
        $events = collect(app(Schedule::class)->events());

        foreach (['env:rollback-pending', 'app:heartbeat'] as $command) {
            $event = $events->first(fn ($event) => str_contains((string) $event->command, $command));

            $this->assertNotNull($event, "Jadwal {$command} tidak terdaftar.");
            $this->assertSame('* * * * *', $event->expression);
        }

        $this->assertTrue($events->contains(fn ($event) => str_contains((string) $event->description, 'HeartbeatJob') || str_contains((string) $event->getSummaryForDisplay(), 'HeartbeatJob')));
    }
}
