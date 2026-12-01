<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuperAdminGuardTest extends TestCase
{
    use RefreshDatabase;

    private function superAdminRole(): Role
    {
        return Role::query()->create([
            'slug' => 'superadmin',
            'name' => 'Superadmin',
            'permissions' => [],
            'is_protected' => true,
        ]);
    }

    private function adminRole(): Role
    {
        return Role::query()->create([
            'slug' => 'admin',
            'name' => 'Admin',
            'permissions' => ['dashboard.view'],
        ]);
    }

    public function test_last_superadmin_cannot_be_deleted(): void
    {
        $user = User::factory()->forRole($this->superAdminRole())->create();

        $this->expectException(DomainException::class);

        $user->delete();
    }

    public function test_last_superadmin_cannot_be_demoted(): void
    {
        $user = User::factory()->forRole($this->superAdminRole())->create();

        $this->expectException(DomainException::class);

        $user->update(['role_id' => $this->adminRole()->id]);
    }

    public function test_last_superadmin_cannot_be_deactivated(): void
    {
        $user = User::factory()->forRole($this->superAdminRole())->create();

        $this->expectException(DomainException::class);

        $user->update(['is_active' => false]);
    }

    public function test_superadmin_can_be_removed_when_another_active_superadmin_exists(): void
    {
        $role = $this->superAdminRole();

        $first = User::factory()->forRole($role)->create();
        User::factory()->forRole($role)->create();

        $first->delete();

        $this->assertDatabaseMissing('users', ['id' => $first->id]);
    }
}
