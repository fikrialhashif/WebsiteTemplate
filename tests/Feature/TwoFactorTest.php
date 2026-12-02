<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Services\TwoFactorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PragmaRX\Google2FA\Google2FA;
use Spatie\Activitylog\Models\Activity;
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
        // Sebelum konfirmasi, memuat ulang setup harus menampilkan kode baru (bukan menyembunyikannya).
        $this->assertCount(8, app(TwoFactorService::class)->begin($user)['codes']);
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

    public function test_wrong_two_factor_code_locks_account_by_setting(): void
    {
        [$user] = $this->confirmedUser();
        Setting::set('security.max_login_attempts', 3, 'security', 'integer');
        Setting::set('security.lockout_minutes', 15, 'security', 'integer');

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('two-factor.challenge'));

        foreach (range(1, 3) as $ignored) {
            $this->post('/two-factor/verify', ['code' => '111111']);
        }

        $user->refresh();
        $this->assertSame(3, $user->failed_login_attempts);
        $this->assertNotNull($user->locked_until);
        $this->assertTrue($user->locked_until->isFuture());
        $this->assertGuest();
    }

    public function test_two_factor_challenge_expires_after_five_minutes(): void
    {
        [$user] = $this->confirmedUser();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('two-factor.challenge'));

        $this->travel(6)->minutes();

        $this->post('/two-factor/verify', ['code' => '111111'])
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_user_required_to_setup_is_limited_to_setup_and_logout(): void
    {
        $role = Role::query()->create(['slug' => 'admin', 'name' => 'Admin', 'permissions' => ['dashboard.view', 'users.view']]);
        Setting::set('security.two_factor_required_roles', ['admin'], 'security', 'json');
        Setting::set('security.captcha_enabled', false, 'security', 'boolean');
        $user = User::factory()->forRole($role)->create(['password' => 'password']);

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('two-factor.setup'));

        $this->get('/dashboard')->assertRedirect(route('two-factor.setup'));
        $this->get('/admin/users')->assertRedirect(route('two-factor.setup'));
        $this->get('/two-factor/setup')->assertOk();

        $this->post('/logout')->assertRedirect(route('login'));
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_disable_two_factor_requires_password_and_is_audited(): void
    {
        $role = Role::query()->create(['slug' => 'user', 'name' => 'User', 'permissions' => ['dashboard.view']]);
        $user = User::factory()->forRole($role)->create(['password' => 'password']);
        app(TwoFactorService::class)->begin($user);
        $user->forceFill(['two_factor_confirmed_at' => now()])->saveQuietly();

        $this->actingAs($user)
            ->post('/two-factor/disable', ['password' => 'wrong-password'])
            ->assertSessionHasErrors('password');
        $this->assertNotNull($user->refresh()->two_factor_confirmed_at);

        $this->actingAs($user)
            ->post('/two-factor/disable', ['password' => 'password'])
            ->assertRedirect();

        $user->refresh();
        $this->assertNull($user->two_factor_secret);
        $this->assertNull($user->two_factor_recovery_codes);
        $this->assertNull($user->two_factor_confirmed_at);
        $this->assertDatabaseHas('activity_log', ['description' => '2fa.disabled']);
    }

    public function test_admin_reset_is_audited_and_forces_setup_for_required_role(): void
    {
        $adminRole = Role::query()->create(['slug' => 'superadmin', 'name' => 'Superadmin', 'permissions' => [], 'is_protected' => true]);
        $admin = User::factory()->forRole($adminRole)->create();
        $role = Role::query()->create(['slug' => 'admin', 'name' => 'Admin', 'permissions' => ['dashboard.view']]);
        Setting::set('security.two_factor_required_roles', ['admin'], 'security', 'json');
        Setting::set('security.captcha_enabled', false, 'security', 'boolean');
        $target = User::factory()->forRole($role)->create(['password' => 'password']);
        app(TwoFactorService::class)->begin($target);
        $target->forceFill(['two_factor_confirmed_at' => now()])->saveQuietly();

        $this->actingAs($admin)
            ->post(route('admin.users.two-factor.reset', $target))
            ->assertRedirect();

        $target->refresh();
        $this->assertNull($target->two_factor_secret);
        $this->assertNull($target->two_factor_confirmed_at);
        $activity = Activity::query()->where('description', '2fa.reset')->firstOrFail();
        $this->assertSame($target->email, $activity->properties['email']);

        $this->post('/logout');
        $this->post('/login', ['email' => $target->email, 'password' => 'password'])
            ->assertRedirect(route('two-factor.setup'));
    }

    public function test_two_factor_verify_requires_password_step_session(): void
    {
        $this->confirmedUser();

        $this->post('/two-factor/verify', ['code' => '111111'])
            ->assertRedirect(route('login'));
        $this->assertGuest();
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

    private function confirmedUser(): array
    {
        $role = Role::query()->create(['slug' => 'admin', 'name' => 'Admin', 'permissions' => ['dashboard.view']]);
        Setting::set('security.two_factor_required_roles', ['admin'], 'security', 'json');
        Setting::set('security.captcha_enabled', false, 'security', 'boolean');
        $user = User::factory()->forRole($role)->create(['password' => 'password']);

        app(TwoFactorService::class)->begin($user);
        $user->forceFill(['two_factor_confirmed_at' => now()])->saveQuietly();

        return [$user];
    }
}
