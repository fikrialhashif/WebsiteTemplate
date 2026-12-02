<?php

namespace Tests\Feature;

use App\Enums\Permission;
use App\Jobs\CreateBackupJob;
use App\Models\Backup;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class BackupUiTest extends TestCase
{
    use RefreshDatabase;

    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'backup-ui-'.Str::uuid();
        File::ensureDirectoryExists($this->directory);
        Storage::fake('backups');
        config(['backup.key_path' => $this->directory.DIRECTORY_SEPARATOR.'backup.key']);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->directory);

        parent::tearDown();
    }

    public function test_user_with_permissions_can_view_and_queue_manual_backup(): void
    {
        Queue::fake();
        $user = $this->userWithBackupPermissions();

        $this->actingAs($user)
            ->get(route('admin.backups.index'))
            ->assertOk()
            ->assertSee('Backup database');

        $this->actingAs($user)
            ->post(route('admin.backups.store'))
            ->assertRedirectContains('/admin/backups/');

        $backup = Backup::query()->firstOrFail();

        $this->assertSame('pending', $backup->status);
        $this->assertSame($user->id, $backup->created_by);
        Queue::assertPushed(CreateBackupJob::class, fn (CreateBackupJob $job): bool => $job->backupId === $backup->id);

        $this->actingAs($user)
            ->get(route('admin.backups.show', $backup))
            ->assertOk()
            ->assertSee($backup->filename)
            ->assertSee('memuat ulang otomatis');
    }

    public function test_backup_pages_render_file_size_without_the_intl_extension(): void
    {
        $user = $this->userWithBackupPermissions();
        $backup = $this->successfulBackup($user);
        $backup->forceFill(['size' => 2048])->save();

        $this->actingAs($user)->get(route('admin.backups.index'))->assertOk()->assertSee('2,0 KB');
        $this->actingAs($user)->get(route('admin.backups.show', $backup))->assertOk()->assertSee('2,0 KB');
    }

    public function test_user_without_backup_permission_is_forbidden(): void
    {
        $role = Role::query()->create([
            'slug' => 'viewer',
            'name' => 'Viewer',
            'permissions' => [Permission::DashboardView->value],
        ]);
        $user = User::factory()->forRole($role)->create();

        $this->actingAs($user)->get(route('admin.backups.index'))->assertForbidden();
        $this->actingAs($user)->post(route('admin.backups.store'))->assertForbidden();
    }

    public function test_download_requires_current_password_and_logs_audit(): void
    {
        $user = $this->userWithBackupPermissions();
        $backup = $this->successfulBackup($user);

        $this->actingAs($user)
            ->from(route('admin.backups.show', $backup))
            ->post(route('admin.backups.download', $backup), ['password' => 'salah'])
            ->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('activity_log', ['description' => 'backup.downloaded']);

        $response = $this->actingAs($user)
            ->post(route('admin.backups.download', $backup), ['password' => 'password']);

        $response->assertDownload($backup->filename);
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertDatabaseHas('activity_log', ['description' => 'backup.downloaded']);
    }

    public function test_download_requires_download_permission(): void
    {
        $role = Role::query()->create([
            'slug' => 'backup-viewer',
            'name' => 'Backup Viewer',
            'permissions' => [Permission::BackupsView->value],
        ]);
        $user = User::factory()->forRole($role)->create();
        $backup = $this->successfulBackup($user);

        $this->actingAs($user)
            ->post(route('admin.backups.download', $backup), ['password' => 'password'])
            ->assertForbidden();
    }

    private function userWithBackupPermissions(): User
    {
        $role = Role::query()->create([
            'slug' => 'backup-manager',
            'name' => 'Backup Manager',
            'permissions' => [
                Permission::DashboardView->value,
                Permission::BackupsView->value,
                Permission::BackupsManage->value,
                Permission::BackupsDownload->value,
            ],
        ]);

        return User::factory()->forRole($role)->create();
    }

    private function successfulBackup(User $user): Backup
    {
        $filename = 'backup-ui-test.sql.gz.enc';
        Storage::disk('backups')->put($filename, 'archive');

        return Backup::query()->create([
            'filename' => $filename,
            'disk' => 'backups',
            'size' => 7,
            'method' => 'php',
            'status' => 'success',
            'database_name' => 'website_template_test',
            'created_by' => $user->id,
        ]);
    }
}
