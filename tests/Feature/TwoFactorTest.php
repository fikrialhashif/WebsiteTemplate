<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Services\TwoFactorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class TwoFactorTest extends TestCase
{
    use RefreshDatabase;

    public function test_secret_is_encrypted_and_recovery_codes_are_hashed(): void
    {
        $role = Role::query()->create(['slug' => 'superadmin', 'name' => 'Superadmin', 'permissions' => [], 'is_protected' => true]);
        $user = User::factory()->forRole($role)->create();
        $result = app(TwoFactorService::class)->begin($user);

        $user->refresh();
        $this->assertNotSame($result['codes'][0], $user->two_factor_recovery_codes[0]);
        $this->assertNotSame('two_factor_secret', $user->getRawOriginal('two_factor_secret'));
        $this->assertCount(8, $result['codes']);
        $this->assertCount(0, app(TwoFactorService::class)->begin($user)['codes']);
    }

    public function test_recovery_code_is_single_use_and_audited(): void
    {
        $role = Role::query()->create(['slug' => 'superadmin', 'name' => 'Superadmin', 'permissions' => [], 'is_protected' => true]);
        $user = User::factory()->forRole($role)->create();
        $service = app(TwoFactorService::class);
        $code = $service->begin($user)['codes'][0];

        $this->assertTrue($service->verify($user, $code));
        $this->assertCount(7, $user->refresh()->two_factor_recovery_codes);
        $this->assertDatabaseHas('activity_log', ['description' => '2fa.recovery_code_used']);

        $user->forceFill(['two_factor_last_code' => null])->saveQuietly();

        $this->assertFalse($service->verify($user, $code));
        $this->assertCount(7, $user->refresh()->two_factor_recovery_codes);
    }

    public function test_totp_code_cannot_be_replayed(): void
    {
        $role = Role::query()->create(['slug' => 'superadmin', 'name' => 'Superadmin', 'permissions' => [], 'is_protected' => true]);
        $user = User::factory()->forRole($role)->create();
        $service = app(TwoFactorService::class);
        $service->begin($user);

        $code = app(Google2FA::class)->getCurrentOtp(decrypt($user->refresh()->two_factor_secret));

        $this->assertTrue($service->verify($user, $code));
        $this->assertNotNull($user->refresh()->two_factor_last_used_at);
        $this->assertFalse($service->verify($user, $code));
    }

    public function test_required_role_redirects_password_login_to_two_factor_setup(): void
    {
        $role = Role::query()->create(['slug' => 'admin', 'name' => 'Admin', 'permissions' => ['dashboard.view']]);
        Setting::set('security.two_factor_required_roles', ['admin'], 'security', 'json');
        Setting::set('security.captcha_enabled', false, 'security', 'boolean');
        $user = User::factory()->forRole($role)->create(['password' => 'password']);

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('two-factor.setup'));
        $this->assertGuest();
    }
}
