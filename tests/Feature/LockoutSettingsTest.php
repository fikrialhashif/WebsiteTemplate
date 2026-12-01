<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LockoutSettingsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $role = Role::query()->create([
            'slug' => 'superadmin',
            'name' => 'Superadmin',
            'permissions' => [],
            'is_protected' => true,
        ]);

        return User::factory()->forRole($role)->create();
    }

    public function test_regular_admin_cannot_change_security_settings(): void
    {
        $role = Role::query()->create([
            'slug' => 'admin',
            'name' => 'Admin',
            'permissions' => ['settings.view', 'settings.update'],
            'is_protected' => false,
        ]);
        $admin = User::factory()->forRole($role)->create();

        $this->actingAs($admin)->put('/admin/settings/lockout', [
            'max_login_attempts' => 3,
            'lockout_minutes' => 15,
        ])->assertForbidden();
    }

    public function test_lockout_settings_accept_bounds_and_audit_change(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->put('/admin/settings/lockout', [
            'max_login_attempts' => 20,
            'lockout_minutes' => 1440,
            'lockout_ip_enabled' => '1',
        ])->assertRedirect();

        $this->assertSame(20, Setting::get('security.max_login_attempts'));
        $this->assertSame(1440, Setting::get('security.lockout_minutes'));
        $this->assertTrue((bool) Setting::get('security.lockout_ip_enabled'));
        $this->assertDatabaseHas('activity_log', ['description' => 'settings.lockout.updated']);
    }

    public function test_lockout_settings_reject_zero_and_out_of_range_values(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->put('/admin/settings/lockout', [
            'max_login_attempts' => 0,
            'lockout_minutes' => 0,
        ])->assertSessionHasErrors(['max_login_attempts', 'lockout_minutes']);
    }
}
