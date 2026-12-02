<?php

namespace Tests\Feature;

use App\Services\EnvBackupService;
use App\Services\EnvKeyManager;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class EnvBackupServiceTest extends TestCase
{
    private string $directory;

    private string $envPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'env-backup-'.Str::uuid();
        $this->envPath = $this->directory.DIRECTORY_SEPARATOR.'.env';

        File::ensureDirectoryExists($this->directory);
        config([
            'env_editor.path' => $this->envPath,
            'env_editor.key_path' => $this->directory.DIRECTORY_SEPARATOR.'envbackup.key',
            'env_editor.backup_path' => $this->directory.DIRECTORY_SEPARATOR.'backups',
            'env_editor.log_path' => $this->directory.DIRECTORY_SEPARATOR.'env-editor.log',
        ]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->directory);

        parent::tearDown();
    }

    public function test_backup_contains_no_secret_and_can_restore_without_database(): void
    {
        $original = "APP_ENV=testing\nAPP_KEY=base64:rahasia-app\nDB_PASSWORD=sentinel-rahasia\n";
        $this->writeEnv($original);

        $metadata = app(EnvBackupService::class)->create('manual', record: false);

        $this->assertFileExists($this->directory.DIRECTORY_SEPARATOR.'backups'.DIRECTORY_SEPARATOR.$metadata['filename']);
        $sidecar = (string) file_get_contents(
            $this->directory.DIRECTORY_SEPARATOR.'backups'.DIRECTORY_SEPARATOR.$metadata['filename'].'.json',
        );

        $this->assertStringNotContainsString('sentinel-rahasia', $sidecar);
        $this->assertStringNotContainsString('rahasia-app', $sidecar);

        config([
            'database.default' => 'mysql',
            'database.connections.mysql.host' => '127.0.0.1',
            'database.connections.mysql.port' => 1,
            'database.connections.mysql.database' => 'tidak_ada',
            'cache.default' => 'database',
        ]);

        $this->writeEnv("APP_ENV=testing\nAPP_KEY=base64:rahasia-app\nDB_PASSWORD=berubah\n");

        $this->artisan('env:restore', [
            'filename' => $metadata['filename'],
            '--no-backup' => true,
        ])->assertSuccessful();

        $this->assertSame($original, file_get_contents($this->envPath));

        $log = (string) file_get_contents($this->directory.DIRECTORY_SEPARATOR.'env-editor.log');
        $this->assertStringContainsString('env.restored', $log);
        $this->assertStringContainsString('DB_PASSWORD', $log);
        $this->assertStringNotContainsString('sentinel-rahasia', $log);
    }

    public function test_restore_rejects_different_app_key_unless_forced(): void
    {
        $this->writeEnv("APP_ENV=testing\nAPP_KEY=base64:lama\nDB_PASSWORD=lama\n");

        $metadata = app(EnvBackupService::class)->create('manual', record: false);
        $this->writeEnv("APP_ENV=testing\nAPP_KEY=base64:baru\nDB_PASSWORD=baru\n");

        $this->artisan('env:restore', [
            'filename' => $metadata['filename'],
            '--no-backup' => true,
        ])->assertFailed();

        $this->assertStringContainsString('APP_KEY=base64:baru', file_get_contents($this->envPath));

        $this->artisan('env:restore', [
            'filename' => $metadata['filename'],
            '--no-backup' => true,
            '--force-key-change' => true,
        ])->assertSuccessful();

        $this->assertSame("APP_ENV=testing\nAPP_KEY=base64:lama\nDB_PASSWORD=lama\n", file_get_contents($this->envPath));
    }

    public function test_restore_checks_checksum_and_leaves_env_untouched_on_tamper(): void
    {
        $this->writeEnv("APP_ENV=testing\nAPP_KEY=base64:lama\nDB_PASSWORD=lama\n");

        $service = app(EnvBackupService::class);
        $metadata = $service->create('manual', record: false);
        $path = $service->path($metadata['filename']);
        $encrypted = (string) file_get_contents($path);
        file_put_contents($path, substr($encrypted, 0, -1).chr(ord(substr($encrypted, -1)) ^ 1));

        $this->writeEnv("APP_ENV=testing\nAPP_KEY=base64:baru\nDB_PASSWORD=baru\n");

        try {
            $service->restore($metadata['filename']);
            $this->fail('Backup yang diubah seharusnya ditolak.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('gagal diverifikasi', $e->getMessage());
            // Hasil dekripsi sementara tidak boleh tersisa di direktori backup.
            $this->assertSame([], glob($service->directory().DIRECTORY_SEPARATOR.'.restore-*') ?: []);
            $this->assertSame("APP_ENV=testing\nAPP_KEY=base64:baru\nDB_PASSWORD=baru\n", file_get_contents($this->envPath));
        }
    }

    public function test_restore_creates_a_pre_restore_backup(): void
    {
        $this->writeEnv("APP_ENV=testing\nAPP_KEY=base64:lama\nDB_PASSWORD=lama\n");
        $metadata = app(EnvBackupService::class)->create('manual', record: false);
        $this->writeEnv("APP_ENV=testing\nAPP_KEY=base64:lama\nDB_PASSWORD=baru\n");

        $this->artisan('env:restore', ['filename' => $metadata['filename']])->assertSuccessful();

        $files = glob($this->directory.DIRECTORY_SEPARATOR.'backups'.DIRECTORY_SEPARATOR.'*.enc');

        $this->assertCount(2, $files);
    }

    public function test_key_is_generated_once_and_command_does_not_overwrite(): void
    {
        $keys = app(EnvKeyManager::class);

        $this->assertFalse($keys->exists());
        $first = $keys->key();
        $this->assertTrue($keys->exists());

        $this->artisan('env-key:generate')->assertFailed();
        $this->assertSame($first, $keys->key());

        File::delete($keys->path());
        $this->artisan('env-key:generate')->assertSuccessful();
        $this->assertTrue($keys->exists());
    }

    private function writeEnv(string $content): void
    {
        File::put($this->envPath, $content);
    }
}
