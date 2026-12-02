<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TwoFactorSetupRedirectTest extends TestCase
{
    use RefreshDatabase;

    private function user(): User
    {
        $role = Role::query()->create(['slug' => 'user', 'name' => 'User', 'permissions' => ['dashboard.view']]);

        return User::factory()->forRole($role)->create();
    }

    public function test_logged_in_user_who_must_set_up_two_factor_reaches_setup_without_loop(): void
    {
        Setting::set('security.two_factor_required_roles', ['user'], 'security', 'json');
        $user = $this->user();

        $this->actingAs($user)->get('/dashboard')->assertRedirect(route('two-factor.setup'));

        $this->actingAs($user)->get('/two-factor/setup')->assertOk()->assertSee('Pasang aplikasi autentikator');
    }
}
