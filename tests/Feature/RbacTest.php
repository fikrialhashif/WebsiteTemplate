<?php

namespace Tests\Feature;

use App\Enums\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\MenuSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RbacTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(MenuSeeder::class);
    }

    public function test_user_without_permission_is_blocked_by_middleware(): void
    {
        $role = Role::query()->create([
            'slug' => 'viewer',
            'name' => 'Viewer',
            'permissions' => [Permission::DashboardView->value],
        ]);

        $user = User::factory()->forRole($role)->create();

        $this->assertFalse($user->can(Permission::UsersView->value));

        $this->actingAs($user)->get('/admin/users')->assertForbidden();
    }

    public function test_user_with_permission_can_access_and_see_the_menu(): void
    {
        $role = Role::query()->create([
            'slug' => 'manager',
            'name' => 'Manager',
            'permissions' => [Permission::DashboardView->value, Permission::UsersView->value],
        ]);

        $user = User::factory()->forRole($role)->create();

        $this->assertTrue($user->can(Permission::UsersView->value));

        $this->actingAs($user)->get('/admin/users')->assertOk();
        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertSee(route('admin.users.index'), false);
    }

    public function test_menu_is_hidden_without_permission(): void
    {
        $role = Role::query()->create([
            'slug' => 'viewer',
            'name' => 'Viewer',
            'permissions' => [Permission::DashboardView->value],
        ]);

        $user = User::factory()->forRole($role)->create();

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertDontSee(route('admin.users.index'), false);
    }

    public function test_superadmin_bypasses_permission_checks(): void
    {
        $role = Role::query()->create([
            'slug' => 'superadmin',
            'name' => 'Superadmin',
            'permissions' => [],
            'is_protected' => true,
        ]);

        $user = User::factory()->forRole($role)->create();

        $this->assertTrue($user->can(Permission::SettingsUpdate->value));
    }
}
