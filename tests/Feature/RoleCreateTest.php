<?php

namespace Tests\Feature;

use App\Enums\Permission;
use App\Enums\RoleSlug;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleCreateTest extends TestCase
{
    use RefreshDatabase;

    private function userWith(Permission ...$permissions): User
    {
        $role = Role::query()->create([
            'slug' => 'tester-'.uniqid(),
            'name' => 'Tester',
            'permissions' => array_map(fn (Permission $p): string => $p->value, $permissions),
        ]);

        return User::factory()->forRole($role)->create();
    }

    public function test_default_user_role_is_called_pengguna_biasa(): void
    {
        $this->assertSame('Pengguna biasa', RoleSlug::User->label());

        $this->seed(RoleSeeder::class);

        $this->assertSame('Pengguna biasa', Role::query()->where('slug', 'user')->value('name'));
    }

    public function test_only_role_managers_see_and_open_the_create_form(): void
    {
        $manager = $this->userWith(Permission::DashboardView, Permission::RolesView, Permission::RolesManage);
        $viewer = $this->userWith(Permission::DashboardView, Permission::RolesView);

        $this->actingAs($manager)->get(route('admin.roles.index'))->assertOk()->assertSee(route('admin.roles.create'), false);
        $this->actingAs($viewer)->get(route('admin.roles.index'))->assertOk()->assertDontSee(route('admin.roles.create'), false);

        $this->actingAs($manager)->get(route('admin.roles.create'))->assertOk()->assertSee('name="permissions[]"', false);
        $this->actingAs($viewer)->get(route('admin.roles.create'))->assertForbidden();
        $this->actingAs($viewer)->post(route('admin.roles.store'), ['name' => 'Operator'])->assertForbidden();
    }

    public function test_manager_creates_a_role_with_permissions_and_it_is_audited(): void
    {
        $manager = $this->userWith(Permission::DashboardView, Permission::RolesView, Permission::RolesManage);

        $this->actingAs($manager)->post(route('admin.roles.store'), [
            'name' => 'Operator Gudang',
            'permissions' => [Permission::DashboardView->value, Permission::UsersView->value],
        ])->assertRedirect(route('admin.roles.index'));

        $role = Role::query()->where('slug', 'operator-gudang')->firstOrFail();

        $this->assertSame('Operator Gudang', $role->name);
        $this->assertEqualsCanonicalizing(['dashboard.view', 'users.view'], $role->permissions);
        $this->assertFalse($role->is_protected);
        $this->assertDatabaseHas('activity_log', ['subject_type' => Role::class, 'subject_id' => $role->id, 'event' => 'created']);

        $this->actingAs($manager)->get(route('admin.roles.index'))->assertSee('Operator Gudang');
    }

    public function test_role_may_start_without_permissions(): void
    {
        $manager = $this->userWith(Permission::RolesView, Permission::RolesManage);

        $this->actingAs($manager)->post(route('admin.roles.store'), ['name' => 'Tamu'])->assertSessionHasNoErrors();

        $this->assertSame([], Role::query()->where('slug', 'tamu')->firstOrFail()->permissions);
    }

    public function test_name_is_required_unique_and_cannot_take_a_system_slug(): void
    {
        $manager = $this->userWith(Permission::RolesView, Permission::RolesManage);
        Role::query()->create(['slug' => 'superadmin', 'name' => 'Superadmin', 'permissions' => [], 'is_protected' => true]);
        Role::query()->create(['slug' => 'operator', 'name' => 'Operator', 'permissions' => []]);

        $this->actingAs($manager)->post(route('admin.roles.store'), ['name' => ''])->assertSessionHasErrors('name');
        $this->actingAs($manager)->post(route('admin.roles.store'), ['name' => 'Operator'])->assertSessionHasErrors('name');
        // Huruf besar/kecil berbeda tetapi menghasilkan slug yang sama dengan peran sistem.
        $this->actingAs($manager)->post(route('admin.roles.store'), ['name' => 'SUPERADMIN'])->assertSessionHasErrors('name');

        $this->assertSame(3, Role::query()->count());
    }

    public function test_unknown_permissions_are_rejected(): void
    {
        $manager = $this->userWith(Permission::RolesView, Permission::RolesManage);

        $this->actingAs($manager)->post(route('admin.roles.store'), ['name' => 'Aneh', 'permissions' => ['bukan.izin']])
            ->assertSessionHasErrors('permissions.0');

        $this->assertDatabaseMissing('roles', ['slug' => 'aneh']);
    }
}
