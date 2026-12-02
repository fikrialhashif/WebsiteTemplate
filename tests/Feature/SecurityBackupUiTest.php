<?php

namespace Tests\Feature;

use App\Enums\Permission;
use App\Models\Backup;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityBackupUiTest extends TestCase
{
    use RefreshDatabase;

    private function userWith(array $permissions): User
    {
        $role = Role::query()->create([
            'slug' => 'ui-'.uniqid(), 'name' => 'UI Tester',
            'permissions' => array_map(fn (Permission $p): string => $p->value, $permissions),
        ]);

        return User::factory()->forRole($role)->create();
    }

    private function backup(string $status): void
    {
        Backup::query()->create([
            'filename' => 'b-'.uniqid().'.sql.gz.enc', 'disk' => 'backups', 'size' => 0, 'method' => null,
            'status' => $status, 'trigger_type' => 'manual', 'database_name' => 'x',
        ]);
    }

    public function test_backup_list_refreshes_itself_only_while_a_backup_is_pending(): void
    {
        $user = $this->userWith([Permission::DashboardView, Permission::BackupsView]);

        $this->backup('success');
        $this->actingAs($user)->get(route('admin.backups.index'))->assertOk()->assertDontSee('data-auto-refresh', false);

        $this->backup('pending');
        $this->actingAs($user)->get(route('admin.backups.index'))->assertOk()
            ->assertSee('data-auto-refresh="5"', false)
            ->assertSee('Ada cadangan yang sedang diproses');
    }

    public function test_security_page_uses_switches_and_tracks_changes(): void
    {
        $user = $this->userWith([Permission::DashboardView, Permission::SettingsView, Permission::SecurityUpdate]);

        $html = $this->actingAs($user)->get(route('admin.security.index'))->assertOk()->getContent();

        $this->assertStringContainsString('name="captcha_enabled"', $html);
        $this->assertStringContainsString('role="switch"', $html);
        $this->assertSame(3, substr_count($html, 'data-track'));
        $this->assertStringContainsString('setelah', $html);
    }
}
