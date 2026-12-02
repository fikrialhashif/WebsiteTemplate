<?php

namespace Tests\Feature;

use App\Models\EnvBackup;
use App\Models\User;
use App\Services\EnvBackupService;
use App\Services\EnvEditorService;
use App\Services\EnvFileService;
use App\Services\EnvPendingManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class EnvEditorServiceTest extends TestCase
{
    use RefreshDatabase;

    private string $directory;

    private string $envPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'env-editor-'.Str::uuid();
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
            'env_editor.db_test_timeout' => 1,
        ]);

        $this->writeEnv($this->envContent());
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->directory);

        parent::tearDown();
    }

    public function test_save_creates_backup_pending_and_audit_without_values(): void
    {
        $user = User::factory()->create();
        $service = app(EnvEditorService::class);
        $input = $service->values();
        $input['DB_HOST'] = '127.0.0.1';
        $input['MAIL_PASSWORD'] = 'sentinel-secret';

        $result = $service->save($input, $this->serviceHash(), $user);

        $this->assertContains('DB_HOST', $result['changed_keys']);
        $this->assertContains('MAIL_PASSWORD', $result['changed_keys']);
        $this->assertStringContainsString('MAIL_PASSWORD=sentinel-secret', file_get_contents($this->envPath));
        $this->assertTrue(app(EnvPendingManager::class)->exists());

        $backup = EnvBackup::query()->firstOrFail();
        $this->assertSame('pre-change', $backup->reason);
        $this->assertSame($user->id, $backup->created_by);
        $this->assertFalse($backup->is_last_known_good);

        $activity = DB::table('activity_log')->where('description', 'env.updated')->first();
        $this->assertNotNull($activity);
        $properties = (string) $activity->properties;
        $this->assertStringContainsString('MAIL_PASSWORD', $properties);
        $this->assertStringNotContainsString('sentinel-secret', $properties);

        $metadata = app(EnvBackupService::class)->markLastKnownGood($backup->filename);
        $this->assertTrue($metadata['last_known_good']);
        $this->assertTrue($backup->fresh()->is_last_known_good);
    }

    public function test_blank_optional_fields_are_not_written_as_empty_values(): void
    {
        $user = User::factory()->create();
        $service = app(EnvEditorService::class);
        $input = $service->values();
        $input['APP_URL'] = 'https://baru.example.test';

        $service->save($input, $this->serviceHash(), $user);

        $written = file_get_contents($this->envPath);
        // KEY="" membuat Laravel memakai string kosong, bukan null (mis. MAIL_URL="" merusak pengiriman email).
        foreach (['MAIL_URL', 'MAIL_SCHEME', 'MAIL_EHLO_DOMAIN', 'MAIL_SENDMAIL_PATH', 'MAIL_LOG_CHANNEL'] as $key) {
            $this->assertStringNotContainsString($key.'=', $written);
        }
        $this->assertStringContainsString('APP_URL=https://baru.example.test', $written);
    }

    public function test_blanking_an_existing_nullable_field_removes_the_line(): void
    {
        $this->writeEnv($this->envContent().'
MAIL_SCHEME=smtps
MAIL_URL=smtp://lama
');
        $user = User::factory()->create();
        $service = app(EnvEditorService::class);
        $input = $service->values();
        $input['MAIL_SCHEME'] = '';
        $input['MAIL_URL'] = '';

        $result = $service->save($input, $this->serviceHash(), $user);

        $written = file_get_contents($this->envPath);
        $this->assertStringNotContainsString('MAIL_SCHEME', $written);
        $this->assertStringNotContainsString('MAIL_URL', $written);
        $this->assertEqualsCanonicalizing(['MAIL_SCHEME', 'MAIL_URL'], $result['changed_keys']);
    }

    public function test_confirm_requires_same_user_and_is_a_separate_request_state(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $service = app(EnvEditorService::class);
        $input = $service->values();
        $input['DB_HOST'] = '127.0.0.1';
        $service->save($input, $this->serviceHash(), $owner);

        try {
            $service->confirm($other);
            $this->fail('Pengguna lain seharusnya tidak dapat konfirmasi.');
        } catch (RuntimeException) {
            $this->assertTrue(app(EnvPendingManager::class)->exists());
        }

        $metadata = $service->confirm($owner);

        $this->assertTrue($metadata['last_known_good']);
        $this->assertFalse(app(EnvPendingManager::class)->exists());
        $this->assertDatabaseHas('activity_log', ['description' => 'env.confirmed']);
    }

    public function test_edit_is_blocked_while_pending(): void
    {
        $user = User::factory()->create();
        $service = app(EnvEditorService::class);
        $input = $service->values();
        $input['DB_HOST'] = '127.0.0.1';
        $service->save($input, $this->serviceHash(), $user);

        try {
            $service->save($input, $this->serviceHash(), $user);
            $this->fail('Edit saat pending seharusnya ditolak.');
        } catch (RuntimeException) {
            $this->assertTrue(app(EnvPendingManager::class)->exists());
        }
    }

    public function test_expired_pending_cannot_be_confirmed(): void
    {
        $user = User::factory()->create();
        $service = app(EnvEditorService::class);
        $input = $service->values();
        $input['DB_HOST'] = '127.0.0.1';
        $service->save($input, $this->serviceHash(), $user);

        $this->travel(11)->minutes();

        $this->expectException(RuntimeException::class);
        $service->confirm($user);
    }

    public function test_rollback_restores_env_and_clears_pending(): void
    {
        $user = User::factory()->create();
        $service = app(EnvEditorService::class);
        $original = file_get_contents($this->envPath);
        $input = $service->values();
        $input['DB_HOST'] = '127.0.0.1';
        $service->save($input, $this->serviceHash(), $user);

        $service->rollback($user);

        $this->assertSame($original, file_get_contents($this->envPath));
        $this->assertFalse(app(EnvPendingManager::class)->exists());
        $this->assertDatabaseHas('activity_log', ['description' => 'env.rolled_back']);
    }

    public function test_stale_hash_is_rejected_before_backup_is_created(): void
    {
        $user = User::factory()->create();
        $service = app(EnvEditorService::class);
        $stale = $this->serviceHash();
        $this->writeEnv($this->envContent()."LOG_LEVEL=debug\n");

        try {
            $service->save(['DB_HOST' => '127.0.0.2'], $stale, $user);
            $this->fail('Hash lama seharusnya ditolak.');
        } catch (RuntimeException) {
            $this->assertSame(0, EnvBackup::query()->count());
            $this->assertFalse(app(EnvPendingManager::class)->exists());
        }
    }

    public function test_invalid_database_candidate_is_rejected_before_writing(): void
    {
        $user = User::factory()->create();
        $service = app(EnvEditorService::class);
        $input = $service->values();
        $input['DB_HOST'] = '127.0.0.1';
        $input['DB_PORT'] = '1';
        $input['DB_PASSWORD'] = 'sentinel-secret';

        try {
            $service->save($input, $this->serviceHash(), $user);
            $this->fail('Koneksi database yang gagal seharusnya menolak perubahan.');
        } catch (RuntimeException $exception) {
            $this->assertStringNotContainsString('sentinel-secret', $exception->getMessage());
            $this->assertStringContainsString('DB_PORT=3306', file_get_contents($this->envPath));
            $this->assertFalse(app(EnvPendingManager::class)->exists());
            $this->assertSame(0, EnvBackup::query()->count());
        }
    }

    public function test_retention_keeps_last_known_good_and_five_newest_backups(): void
    {
        $backups = app(EnvBackupService::class);
        $old = $backups->create('manual');
        $backups->markLastKnownGood($old['filename']);

        $this->travel(40)->days();

        for ($i = 0; $i < 6; $i++) {
            $backups->create('manual');
        }

        $this->travel(40)->days();
        $backups->prune();

        $files = glob($this->directory.DIRECTORY_SEPARATOR.'backups'.DIRECTORY_SEPARATOR.'*.enc');

        $this->assertCount(6, $files);
        $this->assertContains($backups->path($old['filename']), $files);
        $this->assertSame(6, EnvBackup::query()->count());
        $this->assertTrue(EnvBackup::query()->where('filename', $old['filename'])->value('is_last_known_good'));
    }

    private function envContent(): string
    {
        return implode("\n", [
            'APP_NAME=Test',
            'APP_ENV=testing',
            'APP_KEY=base64:test',
            'APP_URL=https://example.test',
            'APP_DEBUG=false',
            'LOG_LEVEL=error',
            'DB_CONNECTION=mysql',
            'DB_HOST=localhost',
            'DB_PORT=3306',
            'DB_DATABASE='.(string) env('DB_DATABASE', 'website_template_test'),
            'DB_USERNAME='.(string) env('DB_USERNAME', 'root'),
            'DB_PASSWORD='.(string) env('DB_PASSWORD', ''),
            'MAIL_MAILER=array',
            'MAIL_HOST=127.0.0.1',
            'MAIL_PORT=2525',
            'MAIL_PASSWORD=',
            'SESSION_DRIVER=database',
            'QUEUE_CONNECTION=sync',
            'CACHE_STORE=array',
            '',
        ]);
    }

    private function writeEnv(string $content): void
    {
        File::put($this->envPath, $content);
    }

    private function serviceHash(): string
    {
        return app(EnvFileService::class)->hash();
    }
}
