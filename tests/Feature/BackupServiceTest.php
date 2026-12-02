<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Backup;
use App\Services\BackupMetadataService;
use App\Services\BackupService;
use App\Services\DatabaseDumper;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class BackupServiceTest extends TestCase
{
    use DatabaseMigrations;

    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'backup-service-'.Str::uuid();
        File::ensureDirectoryExists($this->directory);
        Storage::fake('backups');
        config([
            'backup.disk' => 'backups',
            'backup.key_path' => $this->directory.DIRECTORY_SEPARATOR.'keys'.DIRECTORY_SEPARATOR.'backup.key',
            'backup.batch_size' => 10,
        ]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->directory);

        parent::tearDown();
    }

    public function test_create_writes_encrypted_archive_metadata_and_audit(): void
    {
        $backup = app(BackupService::class)->create('manual', null, 'php');

        $this->assertSame('success', $backup->status);
        $this->assertSame('php', $backup->method);
        $this->assertSame('manual', $backup->trigger_type);
        $this->assertSame(DB::connection()->getDatabaseName(), $backup->database_name);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', (string) $backup->checksum);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', (string) $backup->content_hmac);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{16}$/', (string) $backup->key_id);
        $this->assertGreaterThan(0, $backup->size);
        $this->assertTrue(Storage::disk('backups')->exists($backup->filename));
        $this->assertTrue(Storage::disk('backups')->exists($backup->filename.'.json'));

        $metadata = app(BackupMetadataService::class)->read($backup->filename);
        $this->assertSame($backup->filename, $metadata['filename']);
        $this->assertSame('success', $metadata['status']);

        $activity = Activity::query()->where('description', 'backup.created')->firstOrFail();
        $this->assertSame($backup->id, $activity->properties['backup_id']);
    }

    public function test_backup_without_key_in_production_fails_and_does_not_create_key(): void
    {
        $this->app['env'] = 'production';
        $this->mock(DatabaseDumper::class)
            ->shouldReceive('dump')
            ->once()
            ->andReturn([
                'method' => 'php',
                'database_name' => DB::connection()->getDatabaseName(),
                'database_version' => '8.4.3',
                'migration_version' => null,
            ]);

        try {
            app(BackupService::class)->create('manual');
            $this->fail('Backup tanpa kunci di production seharusnya gagal.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('backup:generate-key', $exception->getMessage());
        } finally {
            $this->app['env'] = 'testing';
        }

        $backup = Backup::query()->firstOrFail();

        $this->assertSame('failed', $backup->status);
        $this->assertStringContainsString('backup:generate-key', (string) $backup->error);
        $this->assertFileDoesNotExist((string) config('backup.key_path'));
        $this->assertFalse(Storage::disk('backups')->exists($backup->filename));
        $this->assertSame([], Storage::disk('backups')->files('.tmp'));
    }

    public function test_failed_dump_marks_backup_failed_and_removes_partial_files(): void
    {
        $this->mock(DatabaseDumper::class)
            ->shouldReceive('dump')
            ->once()
            ->andThrow(new RuntimeException('dump gagal'));

        try {
            app(BackupService::class)->create('manual');
            $this->fail('Backup seharusnya gagal.');
        } catch (RuntimeException $exception) {
            $this->assertSame('dump gagal', $exception->getMessage());
        }

        $backup = Backup::query()->firstOrFail();

        $this->assertSame('failed', $backup->status);
        $this->assertSame('dump gagal', $backup->error);
        $this->assertFalse(Storage::disk('backups')->exists($backup->filename));
        $this->assertFalse(Storage::disk('backups')->exists($backup->filename.'.json'));
        $this->assertSame([], Storage::disk('backups')->files('.tmp'));
        $this->assertDatabaseHas('activity_log', ['description' => 'backup.failed']);
    }

    public function test_retention_keeps_the_three_newest_successful_backups_even_when_old(): void
    {
        $backups = [
            $this->backupAt(40, 'manual'),
            $this->backupAt(39, 'manual'),
            $this->backupAt(38, 'manual'),
            $this->backupAt(37, 'manual'),
        ];

        $deleted = app(BackupService::class)->prune();

        $this->assertSame(1, $deleted);
        $this->assertNull(Backup::query()->find($backups[0]->id));
        $this->assertNotNull(Backup::query()->find($backups[1]->id));
        $this->assertNotNull(Backup::query()->find($backups[2]->id));
        $this->assertNotNull(Backup::query()->find($backups[3]->id));
        $this->assertFalse(Storage::disk('backups')->exists($backups[0]->filename));
    }

    public function test_retention_handles_normal_pre_restore_and_failed_backups(): void
    {
        $this->backupAt(1, 'manual');
        $this->backupAt(2, 'manual');
        $this->backupAt(3, 'manual');
        $normalExpired = $this->backupAt(10, 'manual');
        $preRestoreFresh = $this->backupAt(10, 'pre-restore');
        $preRestoreExpired = $this->backupAt(40, 'pre-restore');
        $failedOld = $this->backupAt(50, 'manual', 'failed');

        $deleted = app(BackupService::class)->prune();

        $this->assertSame(2, $deleted);
        $this->assertNull(Backup::query()->find($normalExpired->id));
        $this->assertNull(Backup::query()->find($preRestoreExpired->id));
        $this->assertNotNull(Backup::query()->find($preRestoreFresh->id));
        $this->assertNotNull(Backup::query()->find($failedOld->id));
    }

    public function test_retention_rejects_invalid_lower_bound(): void
    {
        config(['backup.retention_days' => 0]);

        $this->expectException(RuntimeException::class);

        app(BackupService::class)->prune();
    }

    public function test_sync_registers_archives_from_disk_once(): void
    {
        $filename = 'backup-sync-20261202.sql.gz.enc';
        Storage::disk('backups')->put($filename, 'archive');
        app(BackupMetadataService::class)->write($filename, [
            'filename' => $filename,
            'method' => 'php',
            'checksum' => hash('sha256', 'archive'),
            'content_hmac' => str_repeat('a', 64),
            'encryption' => 'key-file',
            'key_id' => '0123456789abcdef',
            'trigger_type' => 'scheduled',
            'status' => 'success',
            'database_name' => 'website_template_test',
            'database_version' => '8.4.3',
            'migration_version' => '2026_12_01_170100',
            'created_at' => now()->subDay()->toIso8601String(),
        ]);

        $service = app(BackupService::class);

        $this->assertSame(1, $service->sync());
        $this->assertSame(0, $service->sync());

        $backup = Backup::query()->where('filename', $filename)->firstOrFail();

        $this->assertSame('success', $backup->status);
        $this->assertSame('scheduled', $backup->trigger_type);
        $this->assertSame('php', $backup->method);
        $this->assertSame('0123456789abcdef', $backup->key_id);
        $this->assertDatabaseHas('activity_log', ['description' => 'backup.synced']);
    }

    public function test_sync_marks_archive_without_metadata_as_failed(): void
    {
        Storage::disk('backups')->put('backup-orphan.sql.gz.enc', 'archive');

        $this->assertSame(1, app(BackupService::class)->sync());

        $backup = Backup::query()->where('filename', 'backup-orphan.sql.gz.enc')->firstOrFail();

        $this->assertSame('failed', $backup->status);
        $this->assertSame('Metadata backup tidak ditemukan.', $backup->error);
    }

    public function test_sync_command_reports_registered_backups(): void
    {
        Storage::disk('backups')->put('backup-command.sql.gz.enc', 'archive');

        $this->artisan('db:backup:sync')
            ->expectsOutputToContain('1 backup baru didaftarkan.')
            ->assertSuccessful();
    }

    private function backupAt(int $daysAgo, string $trigger, string $status = 'success'): Backup
    {
        $backup = Backup::query()->create([
            'filename' => 'backup-'.Str::uuid().'.sql.gz.enc',
            'disk' => 'backups',
            'trigger_type' => $trigger,
            'status' => $status,
        ]);
        $backup->forceFill(['created_at' => Carbon::now()->subDays($daysAgo)])->save();
        Storage::disk('backups')->put($backup->filename, 'archive');
        app(BackupMetadataService::class)->write($backup->filename, ['filename' => $backup->filename]);

        return $backup;
    }
}
