<?php

namespace Tests\Feature;

use App\Models\Backup;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BackupModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_backup_configuration_uses_private_storage_and_defaults(): void
    {
        $this->assertSame('backups', config('backup.disk'));
        $this->assertSame(storage_path('app/backups'), config('filesystems.disks.backups.root'));
        $this->assertSame(storage_path('app/keys/backup.key'), config('backup.key_path'));
        $this->assertSame(7, config('backup.retention_days'));
        $this->assertSame(3, config('backup.retention_min_successful'));
        $this->assertSame(30, config('backup.pre_restore_retention_days'));
        $this->assertSame('02:00', config('backup.daily_at'));
        $this->assertSame('Asia/Jakarta', config('backup.timezone'));
        $this->assertFalse(str_starts_with(config('backup.key_path'), public_path()));
    }

    public function test_backup_schema_and_model_defaults(): void
    {
        $this->assertTrue(Schema::hasColumns('backups', [
            'filename',
            'disk',
            'size',
            'method',
            'checksum',
            'encryption',
            'key_id',
            'trigger_type',
            'status',
            'error',
            'database_name',
            'database_version',
            'migration_version',
            'created_by',
        ]));

        $role = Role::query()->create([
            'slug' => 'superadmin',
            'name' => 'Superadmin',
            'permissions' => [],
            'is_protected' => true,
        ]);
        $user = User::factory()->forRole($role)->create();

        $backup = Backup::query()->create([
            'filename' => 'backup-20261202-020000-test.gz.enc',
            'created_by' => $user->id,
        ]);

        $backup->refresh();

        $this->assertSame('backups', $backup->disk);
        $this->assertSame('pending', $backup->status);
        $this->assertSame('manual', $backup->trigger_type);
        $this->assertSame('key-file', $backup->encryption);
        $this->assertTrue($backup->creator->is($user));
    }

    public function test_backup_and_key_directories_are_gitignored(): void
    {
        $ignore = file_get_contents(base_path('.gitignore'));

        $this->assertStringContainsString('/storage/app/backups/', $ignore);
        $this->assertStringContainsString('/storage/app/keys/', $ignore);
    }
}
