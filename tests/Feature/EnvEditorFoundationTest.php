<?php

namespace Tests\Feature;

use App\Enums\Permission;
use App\Enums\RoleSlug;
use App\Models\ChecklistRun;
use App\Models\ChecklistState;
use App\Models\EnvBackup;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class EnvEditorFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_config_uses_expected_defaults_and_allowlist(): void
    {
        $this->assertSame(base_path('.env'), config('env_editor.path'));
        $this->assertFalse(config('env_editor.enabled'));
        $this->assertContains('DB_PASSWORD', config('env_editor.allowlist'));
        $this->assertContains('APP_KEY', config('env_editor.locked'));
        $this->assertNotContains('APP_KEY', config('env_editor.allowlist'));
        $this->assertContains('DB_PASSWORD', config('env_editor.secret'));
        $this->assertSame(10, config('env_editor.pending_ttl_minutes'));
    }

    public function test_database_has_foundation_tables_and_models(): void
    {
        $this->assertTrue(Schema::hasTable('env_backups'));
        $this->assertTrue(Schema::hasTable('checklist_runs'));
        $this->assertTrue(Schema::hasTable('checklist_states'));

        EnvBackup::query()->create([
            'filename' => 'env-backup.enc',
            'environment' => 'testing',
            'size' => 10,
            'checksum' => str_repeat('a', 64),
            'key_id' => '1234567890abcdef',
            'reason' => 'manual',
        ]);

        $run = ChecklistRun::query()->create([
            'environment' => 'testing',
            'results' => [['key' => 'example', 'status' => 'pass']],
        ]);

        $state = ChecklistState::query()->create([
            'environment' => 'testing',
            'key' => 'manual.example',
            'status' => 'manual',
            'note' => 'Catatan',
        ]);

        $this->assertSame([['key' => 'example', 'status' => 'pass']], $run->fresh()->results);
        $this->assertSame('Catatan', $state->fresh()->note);
    }

    public function test_permissions_are_superadmin_only_by_default_and_menus_are_seeded(): void
    {
        $this->seed();

        $superadmin = Role::query()->where('slug', RoleSlug::SuperAdmin->value)->firstOrFail();
        $admin = Role::query()->where('slug', RoleSlug::Admin->value)->firstOrFail();

        foreach ([
            Permission::EnvView,
            Permission::EnvUpdate,
            Permission::EnvRestore,
            Permission::ChecklistView,
            Permission::ChecklistManage,
        ] as $permission) {
            $this->assertContains($permission->value, $superadmin->permissions);
            $this->assertNotContains($permission->value, $admin->permissions);
        }

        $this->assertDatabaseHas('menus', [
            'slug' => 'env-editor',
            'route' => 'admin.env.index',
            'permission' => Permission::EnvView->value,
        ]);
        $this->assertDatabaseHas('menus', [
            'slug' => 'go-live-checklist',
            'route' => 'admin.checklist.index',
            'permission' => Permission::ChecklistView->value,
        ]);
    }
}
