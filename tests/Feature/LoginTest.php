<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_unknown_email_and_wrong_password_share_the_same_error(): void
    {
        $role = Role::query()->create([
            'slug' => 'user',
            'name' => 'User',
            'permissions' => ['dashboard.view'],
        ]);

        $user = User::factory()->forRole($role)->create(['password' => 'password']);

        $this->from('/login')->post('/login', [
            'email' => 'tidak-ada@example.com',
            'password' => 'password',
        ])->assertSessionHasErrors(['email' => 'Email atau kata sandi salah.']);

        $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'salah',
        ])->assertSessionHasErrors(['email' => 'Email atau kata sandi salah.']);
    }

    public function test_user_can_login_when_captcha_is_disabled(): void
    {
        Setting::set('security.captcha_enabled', false, 'security', 'boolean');

        $role = Role::query()->create([
            'slug' => 'user',
            'name' => 'User',
            'permissions' => ['dashboard.view'],
        ]);

        $user = User::factory()->forRole($role)->create(['password' => 'password']);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);
    }

    public function test_inactive_user_gets_the_generic_error(): void
    {
        $role = Role::query()->create([
            'slug' => 'user',
            'name' => 'User',
            'permissions' => ['dashboard.view'],
        ]);

        $user = User::factory()->forRole($role)->inactive()->create(['password' => 'password']);

        $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors(['email' => 'Email atau kata sandi salah.']);

        $this->assertGuest();
    }

    public function test_dashboard_requires_authentication(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }
}
