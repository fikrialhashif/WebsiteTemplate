<?php

namespace Tests\Feature;

use App\Services\EnvBackupService;
use App\Services\EnvPendingManager;
use App\Services\EnvReloadService;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\TestCase;

class EnvPendingRollbackTest extends TestCase
{
    private string $directory;

    private string $envPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'env-pending-'.Str::uuid();
        $this->envPath = $this->directory.DIRECTORY_SEPARATOR.'.env';

        File::ensureDirectoryExists($this->directory);
        config([
            'env_editor.path' => $this->envPath,
            'env_editor.key_path' => $this->directory.DIRECTORY_SEPARATOR.'envbackup.key',
            'env_editor.backup_path' => $this->directory.DIRECTORY_SEPARATOR.'backups',
            'env_editor.pending_path' => $this->directory.DIRECTORY_SEPARATOR.'pending',
            'env_editor.log_path' => $this->directory.DIRECTORY_SEPARATOR.'env-editor.log',
            'env_editor.config_cache_path' => $this->directory.DIRECTORY_SEPARATOR.'config.php',
            'env_editor.php_path' => $this->directory.DIRECTORY_SEPARATOR.'php-tidak-ada',
        ]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->directory);

        parent::tearDown();
    }

    public function test_pending_is_only_rolled_back_after_expiry_and_works_without_database(): void
    {
        $original = "APP_ENV=testing\nAPP_KEY=base64:lama\nDB_PASSWORD=lama\n";
        $this->writeEnv($original);

        $backup = app(EnvBackupService::class)->create('pre-change', record: false);
        $this->writeEnv("APP_ENV=testing\nAPP_KEY=base64:lama\nDB_PASSWORD=baru\n");

        app(EnvPendingManager::class)->create([
            'user_id' => 10,
            'before_backup' => $backup['filename'],
            'changed_keys' => ['DB_PASSWORD'],
        ]);

        config([
            'database.default' => 'mysql',
            'database.connections.mysql.host' => '127.0.0.1',
            'database.connections.mysql.port' => 1,
            'database.connections.mysql.database' => 'tidak_ada',
            'cache.default' => 'database',
        ]);

        $this->artisan('env:rollback-pending')->assertSuccessful();
        $this->assertStringContainsString('DB_PASSWORD=baru', file_get_contents($this->envPath));
        $this->assertTrue(app(EnvPendingManager::class)->exists());

        $this->travel(11)->minutes();

        $this->artisan('env:rollback-pending')->assertSuccessful();

        $this->assertSame($original, file_get_contents($this->envPath));
        $this->assertFalse(app(EnvPendingManager::class)->exists());

        $log = (string) file_get_contents($this->directory.DIRECTORY_SEPARATOR.'env-editor.log');
        $this->assertStringContainsString('env.rolled_back', $log);
        $this->assertStringContainsString('expired', $log);
    }

    public function test_force_rollback_runs_before_expiry_and_clears_pending(): void
    {
        $original = "APP_ENV=testing\nAPP_KEY=base64:lama\nDB_PASSWORD=lama\n";
        $this->writeEnv($original);

        $backup = app(EnvBackupService::class)->create('pre-change', record: false);
        $this->writeEnv("APP_ENV=testing\nAPP_KEY=base64:lama\nDB_PASSWORD=baru\n");

        app(EnvPendingManager::class)->create([
            'before_backup' => $backup['filename'],
            'changed_keys' => ['DB_PASSWORD'],
        ]);

        $this->artisan('env:rollback-pending', ['--force' => true])->assertSuccessful();

        $this->assertSame($original, file_get_contents($this->envPath));
        $this->assertFalse(app(EnvPendingManager::class)->exists());
    }

    public function test_reload_clears_config_cache_without_subprocess_and_warns(): void
    {
        File::put($this->directory.DIRECTORY_SEPARATOR.'config.php', 'cached');

        $result = app(EnvReloadService::class)->reload();

        $this->assertFalse($result['subprocess']);
        $this->assertNotNull($result['warning']);
        $this->assertTrue($result['cache_deleted']);
        $this->assertFileDoesNotExist($this->directory.DIRECTORY_SEPARATOR.'config.php');
    }

    public function test_reload_uses_php_subprocess_when_available(): void
    {
        config(['env_editor.php_path' => PHP_BINARY]);
        File::put($this->directory.DIRECTORY_SEPARATOR.'config.php', 'cached');

        $result = app(EnvReloadService::class)->reload();

        $this->assertTrue($result['subprocess']);
        $this->assertNull($result['warning']);
        $this->assertTrue($result['cache_deleted']);
        $this->assertFileDoesNotExist($this->directory.DIRECTORY_SEPARATOR.'config.php');
    }

    private function writeEnv(string $content): void
    {
        File::put($this->envPath, $content);
    }
}
