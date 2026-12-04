<?php

namespace Tests\Feature;

use App\Enums\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminManagementTest extends TestCase
{
    use RefreshDatabase;

    private function superAdmin(): User
    {
        $role = Role::query()->create([
            'slug' => 'superadmin',
            'name' => 'Superadmin',
            'permissions' => [],
            'is_protected' => true,
        ]);

        return User::factory()->forRole($role)->create();
    }

    private function memberRole(): Role
    {
        return Role::query()->create([
            'slug' => 'member',
            'name' => 'Member',
            'permissions' => [Permission::DashboardView->value],
        ]);
    }

    public function test_admin_pages_render(): void
    {
        $admin = $this->superAdmin();
        $memberRole = $this->memberRole();
        $member = User::factory()->forRole($memberRole)->create();

        $this->actingAs($admin)->get('/admin/users')->assertOk();
        $this->actingAs($admin)->get('/admin/users/create')->assertOk();
        $this->actingAs($admin)->get("/admin/users/{$member->id}/edit")->assertOk();
        $this->actingAs($admin)->get('/admin/roles')->assertOk();
        $this->actingAs($admin)->get("/admin/roles/{$memberRole->id}/edit")->assertOk();
        $this->actingAs($admin)->get('/admin/activity-log')->assertOk();
        $this->actingAs($admin)->get('/admin/settings')->assertOk();
        $this->actingAs($admin)->get('/admin/menus')->assertOk();
    }

    public function test_superadmin_can_create_and_update_a_user(): void
    {
        $admin = $this->superAdmin();
        $role = $this->memberRole();

        $this->actingAs($admin)->post('/admin/users', [
            'name' => 'Pengguna Baru',
            'email' => 'baru@example.com',
            'password' => 'Password-awal1',
            'password_confirmation' => 'Password-awal1',
            'role_id' => $role->id,
            'is_active' => '1',
        ])->assertRedirect(route('admin.users.index'));

        $user = User::query()->where('email', 'baru@example.com')->firstOrFail();

        $this->assertTrue($user->must_change_password);
        $this->assertTrue($user->is_active);

        $this->actingAs($admin)->put("/admin/users/{$user->id}", [
            'name' => 'Nama Diubah',
            'email' => 'baru@example.com',
            'role_id' => $role->id,
        ])->assertRedirect(route('admin.users.index'));

        $this->assertSame('Nama Diubah', $user->fresh()->name);
        $this->assertFalse($user->fresh()->is_active);
    }

    public function test_admin_cannot_delete_or_deactivate_own_account(): void
    {
        $admin = $this->superAdmin();

        $this->actingAs($admin)->delete("/admin/users/{$admin->id}")
            ->assertSessionHasErrors('user');

        $this->actingAs($admin)->put("/admin/users/{$admin->id}", [
            'name' => $admin->name,
            'email' => $admin->email,
            'role_id' => $admin->role_id,
        ])->assertSessionHasErrors('is_active');

        $this->assertDatabaseHas('users', ['id' => $admin->id, 'is_active' => true]);
    }

    public function test_role_permissions_can_be_updated_and_protected_role_is_blocked(): void
    {
        $admin = $this->superAdmin();
        $role = $this->memberRole();

        $this->actingAs($admin)->put("/admin/roles/{$role->id}", [
            'permissions' => [Permission::DashboardView->value, Permission::UsersView->value],
        ])->assertRedirect(route('admin.roles.index'));

        $this->assertSame(
            [Permission::DashboardView->value, Permission::UsersView->value],
            $role->fresh()->permissions,
        );

        $this->actingAs($admin)->get("/admin/roles/{$admin->role_id}/edit")->assertForbidden();
    }
}
