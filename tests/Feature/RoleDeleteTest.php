<?php

namespace Tests\Feature;

use App\Enums\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleDeleteTest extends TestCase
{
    use RefreshDatabase;

    private function manager(array $permissions = [Permission::DashboardView, Permission::RolesView, Permission::RolesManage]): User
    {
        $role = Role::query()->create([
            'slug' => 'mgr-'.uniqid(), 'name' => 'Pengelola Peran '.uniqid(),
            'permissions' => array_map(fn (Permission $p): string => $p->value, $permissions),
        ]);

        return User::factory()->forRole($role)->create();
    }

    private function custom(string $name = 'Operator'): Role
    {
        return Role::query()->create(['slug' => str($name)->slug()->value(), 'name' => $name, 'permissions' => []]);
    }

    public function test_unused_custom_role_can_be_deleted_and_is_audited(): void
    {
        $role = $this->custom();

        $this->actingAs($this->manager())->delete(route('admin.roles.destroy', $role))
            ->assertRedirect(route('admin.roles.index'))
            ->assertSessionHas('status', 'Peran berhasil dihapus.');

        $this->assertModelMissing($role);
        $this->assertDatabaseHas('activity_log', ['description' => 'role.deleted']);
    }

    public function test_role_that_still_has_users_cannot_be_deleted(): void
    {
        $role = $this->custom();
        User::factory()->forRole($role)->create();

        $this->actingAs($this->manager())->delete(route('admin.roles.destroy', $role))
            ->assertSessionHasErrors('role');

        $this->assertModelExists($role);
    }

    public function test_protected_roles_cannot_be_deleted(): void
    {
        $protected = Role::query()->create(['slug' => 'sistem', 'name' => 'Sistem', 'permissions' => [], 'is_protected' => true]);

        $this->actingAs($this->manager())->delete(route('admin.roles.destroy', $protected))->assertForbidden();

        $this->assertModelExists($protected);
    }

    public function test_deleting_requires_the_manage_permission(): void
    {
        $role = $this->custom();
        $viewer = $this->manager([Permission::DashboardView, Permission::RolesView]);

        $this->actingAs($viewer)->delete(route('admin.roles.destroy', $role))->assertForbidden();

        $this->assertModelExists($role);
    }

    public function test_roles_page_shows_a_delete_button_only_where_allowed(): void
    {
        $this->custom('Operator');
        $this->custom('Terpakai');
        User::factory()->forRole(Role::query()->where('slug', 'terpakai')->first())->create();

        $html = $this->actingAs($this->manager())->get(route('admin.roles.index'))->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'data-confirm="Hapus peran'));

        $viewerHtml = $this->actingAs($this->manager([Permission::DashboardView, Permission::RolesView]))->get(route('admin.roles.index'))->getContent();
        $this->assertStringNotContainsString('data-confirm', $viewerHtml);
    }
}
