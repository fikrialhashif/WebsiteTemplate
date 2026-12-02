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

        $temporaryFiles = $this->temporaryCredentialFiles('dbrestore-');

        $this->assertRoundTrip('mysqldump', 'mysql');

        $this->assertNoNewTemporaryCredentialFiles('dbrestore-', $temporaryFiles);
    }

    public function test_restore_removes_tables_created_after_backup(): void
    {
        $this->createFixture();
        $backup = app(BackupService::class)->create('manual', null, 'php');
        $this->createTargetTable('restore_created_after_backup');

        $this->artisan('db:restore', [
            'filename' => $backup->filename,
            '--database' => self::TARGET,
            '--restore-method' => 'pdo',
        ])->assertSuccessful();

        $this->assertFalse($this->targetTableExists('restore_created_after_backup'));
        $this->assertSame($this->sourceRows(), $this->targetRows());
    }

    public function test_failed_restore_keeps_pre_restore_backup_and_restarts_app(): void
    {
        $this->createFixture();
        $backup = app(BackupService::class)->create('manual', null, 'php');

        $restorer = new class extends DatabaseRestorer
        {
            public bool $sawDown = false;

            public function restore(string $sqlPath, string $database, string $method = 'auto'): array
            {
                $this->sawDown = app()->isDownForMaintenance();

                throw new RuntimeException('restore gagal');
            }
        };
        $this->app->instance(DatabaseRestorer::class, $restorer);

        try {
            $this->artisan('db:restore', [
                'filename' => $backup->filename,
                '--database' => self::TARGET,
                '--restore-method' => 'pdo',
            ])->run();
            $this->fail('Restore seharusnya gagal.');
        } catch (RuntimeException $exception) {
            $this->assertSame('restore gagal', $exception->getMessage());
        }

        $this->assertTrue($restorer->sawDown);
        $this->assertFalse(app()->isDownForMaintenance());
        $this->assertDatabaseMissing('activity_log', ['description' => 'backup.restored']);

        $preRestore = Backup::query()->where('trigger_type', 'pre-restore')->firstOrFail();

        $this->assertSame('success', $preRestore->status);
        $this->assertTrue(Storage::disk('backups')->exists($preRestore->filename));
    }

    public function test_wrong_checksum_cancels_restore_without_touching_target(): void
    {
        $this->createFixture();
        $backup = app(BackupService::class)->create('manual', null, 'php');
        $backup->forceFill(['checksum' => str_repeat('0', 64)])->save();
        $this->createTargetTable('restore_sentinel');

        try {
            $this->artisan('db:restore', [
                'filename' => $backup->filename,
                '--database' => self::TARGET,
                '--restore-method' => 'pdo',
            ])->run();
            $this->fail('Checksum yang salah seharusnya membatalkan restore.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Checksum file backup tidak cocok.', $exception->getMessage());
        }

        $this->assertTrue($this->targetTableExists('restore_sentinel'));
        $this->assertSame(0, Backup::query()->where('trigger_type', 'pre-restore')->count());
        $this->assertDatabaseMissing('activity_log', ['description' => 'backup.restored']);
    }

    public function test_wrong_hmac_cancels_restore_without_touching_target(): void
    {
        $this->createFixture();
        $backup = app(BackupService::class)->create('manual', null, 'php');
        $backup->forceFill(['content_hmac' => str_repeat('0', 64)])->save();
        $this->createTargetTable('restore_sentinel');

        try {
            $this->artisan('db:restore', [
                'filename' => $backup->filename,
                '--database' => self::TARGET,
                '--restore-method' => 'pdo',
            ])->run();
            $this->fail('HMAC yang salah seharusnya membatalkan restore.');
        } catch (RuntimeException $exception) {
            $this->assertSame('HMAC upload tidak cocok.', $exception->getMessage());
        }

        $this->assertTrue($this->targetTableExists('restore_sentinel'));
        $this->assertSame(1, Backup::query()->where('trigger_type', 'pre-restore')->count());
        $this->assertDatabaseMissing('activity_log', ['description' => 'backup.restored']);
    }

    public function test_wrong_key_cancels_restore_without_touching_target(): void
    {
        $this->createFixture();
        $backup = app(BackupService::class)->create('manual', null, 'php');
        $wrongKeyId = $backup->key_id === str_repeat('0', 16) ? str_repeat('1', 16) : str_repeat('0', 16);
        $backup->forceFill(['key_id' => $wrongKeyId])->save();
        $this->createTargetTable('restore_sentinel');

        try {
            $this->artisan('db:restore', [
                'filename' => $backup->filename,
                '--database' => self::TARGET,
                '--restore-method' => 'pdo',
            ])->run();
            $this->fail('Kunci yang salah seharusnya membatalkan restore.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Kunci upload tidak cocok.', $exception->getMessage());
        }

        $this->assertTrue($this->targetTableExists('restore_sentinel'));
        $this->assertSame(1, Backup::query()->where('trigger_type', 'pre-restore')->count());
        $this->assertDatabaseMissing('activity_log', ['description' => 'backup.restored']);
    }

    public function test_missing_key_cancels_restore_without_touching_target(): void
    {
        $this->createFixture();
        $backup = app(BackupService::class)->create('manual', null, 'php');
        File::delete((string) config('backup.key_path'));
        $this->createTargetTable('restore_sentinel');

        try {
            $this->artisan('db:restore', [
                'filename' => $backup->filename,
                '--database' => self::TARGET,
                '--restore-method' => 'pdo',
            ])->run();
            $this->fail('Kunci yang hilang seharusnya membatalkan restore.');
        } catch (RuntimeException $exception) {
            $this->assertSame('File upload gagal diverifikasi.', $exception->getMessage());
        }

        $this->assertTrue($this->targetTableExists('restore_sentinel'));
        $this->assertSame(1, Backup::query()->where('trigger_type', 'pre-restore')->count());
        $this->assertDatabaseMissing('activity_log', ['description' => 'backup.restored']);
    }

    public function test_restore_failure_removes_temporary_credentials(): void
    {
        if (app(DatabaseRestorer::class)->mysqlPath() === null) {
            $this->markTestSkipped('Klien mysql tidak tersedia pada lingkungan ini.');
        }

        $temporaryFiles = $this->temporaryCredentialFiles('dbrestore-');
        $sqlPath = $this->directory.DIRECTORY_SEPARATOR.'invalid.sql';
        file_put_contents($sqlPath, 'BUKAN SQL;');

        try {
            app(DatabaseRestorer::class)->restore($sqlPath, self::TARGET, 'mysql');
            $this->fail('Restore SQL tidak valid seharusnya gagal.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('Restore mysql gagal', $exception->getMessage());
        }

        $this->assertNoNewTemporaryCredentialFiles('dbrestore-', $temporaryFiles);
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

    private function createTargetTable(string $table): void
    {
        $this->targetPdo()->exec('CREATE TABLE `'.$table.'` (`id` INT PRIMARY KEY) ENGINE=InnoDB');
    }

    private function targetTableExists(string $table): bool
    {
        $statement = $this->targetPdo()->prepare(
            'SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?',
        );
        $statement->execute([self::TARGET, $table]);

        return (int) $statement->fetchColumn() > 0;
    }

    private function targetPdo(): PDO
    {
        $config = config('database.connections.mysql');
        $dsn = ! empty($config['unix_socket'])
            ? "mysql:unix_socket={$config['unix_socket']};dbname=".self::TARGET.';charset=utf8mb4'
            : "mysql:host={$config['host']};port={$config['port']};dbname=".self::TARGET.';charset=utf8mb4';

        return new PDO(
            $dsn,
            (string) $config['username'],
            (string) $config['password'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
        );
    }

    /**
     * @return list<string>
     */
    private function temporaryCredentialFiles(string $prefix): array
    {
        return glob(sys_get_temp_dir().DIRECTORY_SEPARATOR.$prefix.'*') ?: [];
    }

    /**
     * @param  list<string>  $before
     */
    private function assertNoNewTemporaryCredentialFiles(string $prefix, array $before): void
    {
        $this->assertSame([], array_values(array_diff($this->temporaryCredentialFiles($prefix), $before)));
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
