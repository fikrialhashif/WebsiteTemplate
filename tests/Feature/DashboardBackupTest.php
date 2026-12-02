<?php

namespace Tests\Feature;

use App\Enums\Permission;
use App\Models\Backup;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardBackupTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_warns_when_there_is_no_successful_backup(): void
    {
        $user = $this->userWithPermissions(Permission::DashboardView, Permission::BackupsView);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Belum ada cadangan berhasil dalam 2 hari terakhir.')
            ->assertSee(route('admin.backups.index'), false);
    }

    public function test_dashboard_warns_when_latest_successful_backup_is_stale(): void
    {
        $user = $this->userWithPermissions(Permission::DashboardView, Permission::BackupsView);
        $this->successfulBackup(now()->subDays(3));

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Belum ada cadangan berhasil dalam 2 hari terakhir.');
    }

    public function test_dashboard_does_not_warn_for_recent_successful_backup(): void
    {
        $user = $this->userWithPermissions(Permission::DashboardView, Permission::BackupsView);
        $this->successfulBackup(now()->subHour());

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertDontSee('Belum ada cadangan berhasil');
    }

    public function test_dashboard_warning_is_hidden_without_backup_permission(): void
    {
        $user = $this->userWithPermissions(Permission::DashboardView);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertDontSee('Belum ada cadangan berhasil');
    }

    public function test_dashboard_shows_real_counts_and_no_development_notes(): void
    {
        $user = $this->userWithPermissions(
            Permission::DashboardView,
            Permission::UsersView,
            Permission::RolesView,
            Permission::ActivityLogView,
            Permission::BackupsView,
        );
        User::factory()->count(2)->create(['role_id' => $user->role_id]);
        $this->successfulBackup(now()->subHour());

        $response = $this->actingAs($user)->get('/dashboard')->assertOk();

        $this->assertSame(3, $response->viewData('stats')['users']['value']);
        $this->assertSame(1, $response->viewData('stats')['roles']['value']);
        $this->assertSame(1, $response->viewData('stats')['backups']['value']);
        $response->assertDontSee('Fase ')->assertDontSee('Statistik contoh')->assertDontSee('Fondasi');
    }

    public function test_dashboard_hides_cards_the_user_may_not_view(): void
    {
        $user = $this->userWithPermissions(Permission::DashboardView);

        $response = $this->actingAs($user)->get('/dashboard')->assertOk();

        $this->assertSame([], $response->viewData('stats'));
    }

    private function userWithPermissions(Permission ...$permissions): User
    {
        $role = Role::query()->create([
            'slug' => 'dashboard-'.implode('-', array_map(fn (Permission $permission): string => str_replace('.', '-', $permission->value), $permissions)),
            'name' => 'Dashboard Tester',
            'permissions' => array_map(fn (Permission $permission): string => $permission->value, $permissions),
        ]);

        return User::factory()->forRole($role)->create();
    }

    private function successfulBackup(\DateTimeInterface $createdAt): Backup
    {
        $backup = Backup::query()->create([
            'filename' => 'dashboard-'.uniqid().'.sql.gz.enc',
            'disk' => 'backups',
            'size' => 1024,
            'method' => 'php',
            'status' => 'success',
            'trigger_type' => 'manual',
            'database_name' => 'website_template_test',
        ]);

        $backup->forceFill(['created_at' => $createdAt])->saveQuietly();

        return $backup;
    }
}
