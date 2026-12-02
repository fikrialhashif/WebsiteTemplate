<?php

namespace Tests\Feature;

use App\Models\Backup;
use App\Services\BackupService;
use App\Services\DatabaseDumper;
use App\Services\DatabaseRestorer;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PDO;
use RuntimeException;
use Tests\TestCase;

class BackupRestoreCommandTest extends TestCase
{
    use DatabaseMigrations;

    private const TARGET = 'website_template_restore_test';

    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'backup-restore-'.Str::uuid();
        File::ensureDirectoryExists($this->directory);
        Storage::fake('backups');
        config([
            'backup.disk' => 'backups',
            'backup.key_path' => $this->directory.DIRECTORY_SEPARATOR.'keys'.DIRECTORY_SEPARATOR.'backup.key',
            'backup.restore_test_database' => self::TARGET,
            'backup.batch_size' => 50,
        ]);

        $this->dropTargetDatabase();
        $this->createTargetDatabase();
    }

    protected function tearDown(): void
    {
        DB::purge('restore_target');
        $this->dropTargetDatabase();
        File::deleteDirectory($this->directory);
        File::delete(storage_path('logs/backup-restore.log'));

        parent::tearDown();
    }

    public function test_php_backup_restores_with_pdo_and_preserves_data(): void
    {
        $this->assertRoundTrip('php', 'pdo');
    }

    public function test_mysqldump_backup_restores_with_mysql_client(): void
    {
        if (app(DatabaseDumper::class)->mysqldumpPath() === null || app(DatabaseRestorer::class)->mysqlPath() === null) {
            $this->markTestSkipped('mysqldump/mysql tidak tersedia pada lingkungan ini.');
        }

        $this->assertRoundTrip('mysqldump', 'mysql');
    }

    public function test_restore_rejects_database_other_than_configured_or_test_target(): void
    {
        Storage::disk('backups')->put('backup-reject.sql.gz.enc', 'archive');
        $backup = Backup::query()->create([
            'filename' => 'backup-reject.sql.gz.enc',
            'status' => 'success',
            'key_id' => '0123456789abcdef',
            'content_hmac' => str_repeat('a', 64),
        ]);

        try {
            $this->artisan('db:restore', [
                'filename' => $backup->filename,
                '--database' => 'website_template_lain',
            ])->run();
            $this->fail('Restore ke database lain seharusnya ditolak.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Restore hanya diizinkan ke database yang dikonfigurasi.', $exception->getMessage());
        }

        $this->assertDatabaseMissing('activity_log', ['description' => 'backup.restored']);
    }

    private function assertRoundTrip(string $backupMethod, string $restoreMethod): void
    {
        $this->createFixture();
        $backup = app(BackupService::class)->create('manual', null, $backupMethod);
        $backup->forceFill(['migration_version' => '0000_migrasi_lama'])->save();

        $this->artisan('db:restore', [
            'filename' => $backup->filename,
            '--database' => self::TARGET,
            '--restore-method' => $restoreMethod,
        ])
            ->expectsOutputToContain("Restore {$backup->filename} ke ".self::TARGET.' selesai.')
            ->expectsOutputToContain('Jalankan php artisan migrate.')
            ->assertSuccessful();

        $this->assertFalse(app()->isDownForMaintenance());
        $this->assertSame($this->sourceRows(), $this->targetRows());
        $this->assertSame(1, Backup::query()->where('trigger_type', 'pre-restore')->count());
        $this->assertDatabaseHas('activity_log', ['description' => 'backup.restored']);

        $log = file_get_contents(storage_path('logs/backup-restore.log'));
        $this->assertStringContainsString($backup->filename, $log);
        $this->assertStringContainsString(self::TARGET, $log);
    }

    private function createFixture(): void
    {
        Schema::create('restore_people', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->text('note')->nullable();
            $table->json('meta')->nullable();
        });

        DB::table('restore_people')->insert([
            [
                'name' => 'unicode é 😀',
                'note' => 'semi;colon',
                'meta' => '{"json":true}',
            ],
            [
                'name' => 'nullable',
                'note' => null,
                'meta' => null,
            ],
        ]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function sourceRows(): array
    {
        return DB::table('restore_people')->orderBy('id')->get()
            ->map(fn (object $row): array => (array) $row)
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function targetRows(): array
    {
        $config = config('database.connections.mysql');
        config(['database.connections.restore_target' => array_merge($config, ['database' => self::TARGET])]);
        DB::purge('restore_target');

        $rows = DB::connection('restore_target')->table('restore_people')->orderBy('id')->get()
            ->map(fn (object $row): array => (array) $row)
            ->all();

        DB::purge('restore_target');

        return $rows;
    }

    private function createTargetDatabase(): void
    {
        $this->serverPdo()->exec(
            'CREATE DATABASE `'.self::TARGET.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci',
        );
    }

    private function dropTargetDatabase(): void
    {
        $this->serverPdo()->exec('DROP DATABASE IF EXISTS `'.self::TARGET.'`');
    }

    private function serverPdo(): PDO
    {
        $config = config('database.connections.mysql');
        $dsn = ! empty($config['unix_socket'])
            ? "mysql:unix_socket={$config['unix_socket']}"
            : "mysql:host={$config['host']};port={$config['port']}";

        return new PDO(
            $dsn,
            (string) $config['username'],
            (string) $config['password'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
        );
    }
}
