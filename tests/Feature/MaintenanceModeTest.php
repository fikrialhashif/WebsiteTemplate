<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Services\TwoFactorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class MaintenanceModeTest extends TestCase
{
    use RefreshDatabase;

    public function test_logged_in_non_superadmin_is_logged_out_when_maintenance_is_enabled(): void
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

    public function test_non_superadmin_login_is_rejected_during_maintenance(): void
    {
        Setting::set('system.maintenance_mode', true, 'system', 'boolean');
        Setting::set('security.captcha_enabled', false, 'security', 'boolean');
        $role = Role::query()->create(['slug' => 'user', 'name' => 'User', 'permissions' => ['dashboard.view']]);
        $user = User::factory()->forRole($role)->create(['password' => 'password']);

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_superadmin_two_factor_login_still_works_during_maintenance(): void
    {
        Setting::set('system.maintenance_mode', true, 'system', 'boolean');
        Setting::set('security.captcha_enabled', false, 'security', 'boolean');
        $role = Role::query()->create(['slug' => 'superadmin', 'name' => 'Superadmin', 'permissions' => [], 'is_protected' => true]);
        $user = User::factory()->forRole($role)->create(['password' => 'password']);
        app(TwoFactorService::class)->begin($user);
        $user->forceFill(['two_factor_confirmed_at' => now()])->saveQuietly();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('two-factor.challenge'));
        $this->get('/two-factor/challenge')->assertOk();

        $code = app(Google2FA::class)->getCurrentOtp(decrypt($user->refresh()->two_factor_secret));

        $this->post('/two-factor/verify', ['code' => $code])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->get('/dashboard')->assertOk();
    }

    public function test_two_factor_disable_is_blocked_for_non_superadmin_during_maintenance(): void
    {
        $role = Role::query()->create(['slug' => 'user', 'name' => 'User', 'permissions' => ['dashboard.view']]);
        $user = User::factory()->forRole($role)->create();
        Setting::set('system.maintenance_mode', true, 'system', 'boolean');

        $this->actingAs($user)->post('/two-factor/disable', ['password' => 'password'])->assertStatus(503);
        $this->assertGuest();
    }

    public function test_guests_see_the_maintenance_page_on_protected_urls_but_can_reach_login(): void
    {
        Setting::set('system.maintenance_mode', true, 'system', 'boolean');

        foreach (['/dashboard', '/admin/users', '/styleguide', '/'] as $url) {
            $this->get($url)->assertStatus(503)->assertSee('Sistem sedang maintenance');
        }

        $this->get('/login')->assertOk();
    }
}
