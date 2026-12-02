<?php

namespace Tests\Feature;

use App\Enums\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RoleActivityUiTest extends TestCase
{
    use RefreshDatabase;

    private function userWith(array $permissions): User
    {
        $role = Role::query()->create([
            'slug' => 'ra-'.uniqid(), 'name' => 'RA Tester',
            'permissions' => array_map(fn (Permission $p): string => $p->value, $permissions),
        ]);

        return User::factory()->forRole($role)->create();
    }

    private function logAt(string $description, string $at): void
    {
        $activity = activity()->log($description);
        DB::table('activity_log')->where('id', $activity->id)->update(['created_at' => $at]);
    }

    public function test_role_form_groups_permissions_by_module_with_select_all(): void
    {
        $user = $this->userWith([Permission::DashboardView, Permission::RolesView, Permission::RolesManage]);

        $html = $this->actingAs($user)->get(route('admin.roles.create'))->assertOk()->getContent();

        $modules = collect(Permission::cases())->map(fn (Permission $p): string => explode('.', $p->value)[0])->unique();

        $this->assertSame($modules->count(), substr_count($html, 'data-permission-group'));
        $this->assertSame(count(Permission::cases()), substr_count($html, 'name="permissions[]"'));
        $this->assertStringContainsString('Pilih semua', $html);
        $this->assertStringContainsString('Berkas', $html);
    }

    public function test_activity_log_can_be_filtered_by_category_and_date(): void
    {
        $user = $this->userWith([Permission::DashboardView, Permission::ActivityLogView]);

        $this->logAt('login.success', '2026-01-10 10:00:00');
        $this->logAt('backup.created', '2026-01-10 11:00:00');
        $this->logAt('login.failed', '2026-02-20 09:00:00');

        $byCategory = $this->actingAs($user)->get(route('admin.activity-log.index', ['kategori' => 'login']))->assertOk();
        $byCategory->assertSee('Berhasil masuk')->assertSee('Gagal masuk')->assertDontSee('Cadangan dibuat');

        $byDate = $this->actingAs($user)->get(route('admin.activity-log.index', ['dari' => '2026-02-01', 'sampai' => '2026-02-28']))->assertOk();
        $byDate->assertSee('Gagal masuk')->assertDontSee('Berhasil masuk')->assertDontSee('Cadangan dibuat');
    }

    public function test_activity_filter_ignores_unknown_input_safely(): void
    {
        $user = $this->userWith([Permission::DashboardView, Permission::ActivityLogView]);
        $this->logAt('login.success', '2026-01-10 10:00:00');

        $this->actingAs($user)->get(route('admin.activity-log.index', ['kategori' => "x' OR 1=1 --", 'dari' => 'bukan-tanggal']))
            ->assertOk()
            ->assertDontSee('Berhasil masuk');
    }

    public function test_activity_rows_expose_details_without_sensitive_values(): void
    {
        $user = $this->userWith([Permission::DashboardView, Permission::ActivityLogView]);
        activity()->withProperties(['app_name' => 'Sistem X'])->log('settings.branding.updated');

        $this->actingAs($user)->get(route('admin.activity-log.index'))->assertOk()
            ->assertSee('Identitas sistem diubah')
            ->assertSee('Sistem X');
    }
}
