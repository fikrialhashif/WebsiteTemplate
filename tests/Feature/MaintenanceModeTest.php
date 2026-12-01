<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MaintenanceModeTest extends TestCase
{
    use RefreshDatabase;

    public function test_maintenance_returns_503_and_retry_header_for_regular_user(): void
    {
        $role = Role::query()->create(['slug' => 'user', 'name' => 'User', 'permissions' => ['dashboard.view']]);
        $user = User::factory()->forRole($role)->create();
        Setting::set('system.maintenance_mode', true, 'system', 'boolean');

        $this->actingAs($user)->get('/dashboard')
            ->assertStatus(503)
            ->assertHeader('Retry-After', '300');
        $this->assertGuest();
    }

    public function test_login_and_superadmin_remain_available_during_maintenance(): void
    {
        Setting::set('system.maintenance_mode', true, 'system', 'boolean');
        $this->get('/login')->assertOk();

        $role = Role::query()->create(['slug' => 'superadmin', 'name' => 'Superadmin', 'permissions' => [], 'is_protected' => true]);
        $admin = User::factory()->forRole($role)->create();
        $this->actingAs($admin)->get('/dashboard')->assertOk();
    }
}
