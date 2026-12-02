<?php

namespace Tests\Feature;

use App\Enums\Permission;
use App\Models\Backup;
use App\Models\Role;
use App\Models\User;
use App\Services\BackupService;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class BackupSqlDownloadTest extends TestCase
{
    use DatabaseMigrations;

    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'backup-sql-'.Str::uuid();
        File::ensureDirectoryExists($this->directory);
        Storage::fake('backups');
        config([
            'backup.disk' => 'backups',
            'backup.key_path' => $this->directory.DIRECTORY_SEPARATOR.'backup.key',
        ]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->directory);

        parent::tearDown();
    }

    private function downloader(): User
    {
        $role = Role::query()->create([
            'slug' => 'downloader',
            'name' => 'Downloader',
            'permissions' => [Permission::DashboardView->value, Permission::BackupsView->value, Permission::BackupsDownload->value],
        ]);

        return User::factory()->forRole($role)->create(['password' => 'password']);
    }

    private function realBackup(): Backup
    {
        return app(BackupService::class)->create('manual', null, 'php');
    }

    public function test_download_returns_plain_sql_while_storage_stays_encrypted(): void
    {
        $user = $this->downloader();
        $backup = $this->realBackup();

        // Di disk tetap terenkripsi.
        $this->assertStringEndsWith('.sql.gz.enc', $backup->filename);
        $this->assertSame('FENC', substr(Storage::disk('backups')->get($backup->filename), 0, 4));

        $response = $this->actingAs($user)->post(route('admin.backups.download', $backup), ['password' => 'password']);

        $response->assertOk();
        $name = preg_replace('/\.sql\.gz\.enc$/', '.sql', $backup->filename);
        $response->assertDownload($name);

        $sql = file_get_contents($response->baseResponse->getFile()->getPathname());
        $this->assertStringContainsString('CREATE TABLE `users`', $sql);
        $this->assertStringContainsString('INSERT INTO `users`', $sql);
        $this->assertStringContainsString('-- Dump completed', $sql);

        $cache = (string) $response->headers->get('Cache-Control');
        $this->assertStringContainsString('no-store', $cache);
        $this->assertStringContainsString('private', $cache);
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));

        $this->assertDatabaseHas('activity_log', ['description' => 'backup.downloaded']);
    }

    public function test_download_needs_the_current_password(): void
    {
        $user = $this->downloader();
        $backup = $this->realBackup();

        $this->actingAs($user)->from(route('admin.backups.show', $backup))
            ->post(route('admin.backups.download', $backup), ['password' => 'salah'])
            ->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('activity_log', ['description' => 'backup.downloaded']);
    }

    public function test_tampered_archive_is_not_served_as_sql(): void
    {
        $user = $this->downloader();
        $backup = $this->realBackup();
        $bytes = Storage::disk('backups')->get($backup->filename);
        Storage::disk('backups')->put($backup->filename, substr($bytes, 0, -1).chr(ord(substr($bytes, -1)) ^ 1));

        $this->actingAs($user)->from(route('admin.backups.show', $backup))
            ->post(route('admin.backups.download', $backup), ['password' => 'password'])
            ->assertRedirect(route('admin.backups.show', $backup))
            ->assertSessionHasErrors('backup');

        $this->assertDatabaseMissing('activity_log', ['description' => 'backup.downloaded']);
        $this->assertSame([], glob(Storage::disk('backups')->path('.tmp').DIRECTORY_SEPARATOR.'download-*') ?: []);
    }
}
