<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class TwoFactorActivationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  list<string>  $permissions
     */
    private function user(array $permissions = ['dashboard.view'], string $slug = 'staff'): User
    {
        $role = Role::query()->firstOrCreate(
            ['slug' => $slug],
            ['name' => ucfirst($slug), 'permissions' => $permissions],
        );

        return User::factory()->forRole($role)->create(['password' => 'password']);
    }

    public function test_security_admin_can_choose_roles_that_require_two_factor(): void
    {
        $admin = $this->user(['dashboard.view', 'settings.view', 'security.update'], 'sec');
        Role::query()->create(['slug' => 'ops', 'name' => 'Ops', 'permissions' => []]);

        $this->actingAs($admin)->get(route('admin.security.index'))
            ->assertOk()
            ->assertSee('name="roles[]" value="ops"', false);

        $this->actingAs($admin)->put(route('admin.settings.two-factor'), ['roles' => ['ops']])
            ->assertSessionHasNoErrors();

        $this->assertSame(['ops'], Setting::get('security.two_factor_required_roles'));

        $properties = Activity::query()->where('description', 'settings.two_factor.updated')->firstOrFail()->properties->toArray();
        $this->assertSame([], $properties['old']['roles']);
        $this->assertSame(['ops'], $properties['roles']);

        $this->actingAs($admin)->put(route('admin.settings.two-factor'), [])->assertSessionHasNoErrors();
        $this->assertSame([], Setting::get('security.two_factor_required_roles'));
    }

    public function test_unknown_roles_and_missing_permission_are_rejected(): void
    {
        $admin = $this->user(['dashboard.view', 'settings.view', 'security.update'], 'sec');
        $viewer = $this->user(['dashboard.view', 'settings.view'], 'viewer');

        $this->actingAs($admin)->put(route('admin.settings.two-factor'), ['roles' => ['tidak-ada']])
            ->assertSessionHasErrors('roles.0');
        $this->actingAs($viewer)->put(route('admin.settings.two-factor'), ['roles' => ['viewer']])->assertForbidden();

        $this->assertNull(Setting::get('security.two_factor_required_roles'));
    }

    public function test_account_page_offers_activation_until_two_factor_is_confirmed(): void
    {
        $user = $this->user();

        $this->actingAs($user)->get(route('account.security'))
            ->assertOk()
            ->assertSee(route('two-factor.enable'), false)
            ->assertDontSee(route('two-factor.disable'), false);

        $user->forceFill(['two_factor_confirmed_at' => now()])->saveQuietly();

        $this->actingAs($user->fresh())->get(route('account.security'))
            ->assertSee(route('two-factor.disable'), false)
            ->assertDontSee(route('two-factor.enable'), false);
    }

    public function test_enabling_requires_the_current_password(): void
    {
        $user = $this->user();

        $this->actingAs($user)->post(route('two-factor.enable'), ['password' => 'salah'])
            ->assertSessionHasErrors('password');

        $this->assertNull(session('login.two_factor_user_id'));
    }

    public function test_logged_in_user_can_activate_two_factor_and_stay_signed_in(): void
    {
        $user = $this->user();

        $this->actingAs($user)->post(route('two-factor.enable'), ['password' => 'password'])
            ->assertRedirect(route('two-factor.setup'));

        $this->actingAs($user)->get(route('two-factor.setup'))->assertOk()->assertSee('Pasang aplikasi autentikator');

        $secret = decrypt($user->refresh()->two_factor_secret);
        $code = app(Google2FA::class)->getCurrentOtp($secret);

        $this->actingAs($user)->post(route('two-factor.verify'), ['code' => $code])
            ->assertRedirect(route('account.security'))
            ->assertSessionHas('status');

        $this->assertNotNull($user->refresh()->two_factor_confirmed_at);
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('activity_log', ['description' => '2fa.enabled']);
        // Mengaktifkan 2FA bukan login baru.
        $this->assertSame(0, Activity::query()->where('description', 'login.success')->count());
    }

    public function test_wrong_code_does_not_activate_two_factor(): void
    {
        $user = $this->user();

        $this->actingAs($user)->post(route('two-factor.enable'), ['password' => 'password']);
        $this->actingAs($user)->post(route('two-factor.verify'), ['code' => '000000'])
            ->assertSessionHasErrors('code');

        $this->assertNull($user->refresh()->two_factor_confirmed_at);
    }
}
