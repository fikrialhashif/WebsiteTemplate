<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class LockoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_account_is_locked_after_max_failed_attempts_and_can_be_unlocked(): void
    {
        Setting::set('security.max_login_attempts', 3, 'security', 'integer');
        Setting::set('security.lockout_minutes', 15, 'security', 'integer');
        Setting::set('security.captcha_enabled', false, 'security', 'boolean');

        $role = Role::query()->create([
            'slug' => 'user',
            'name' => 'User',
            'permissions' => ['dashboard.view'],
        ]);

        $user = User::factory()->forRole($role)->create(['password' => 'password']);

        for ($attempt = 1; $attempt <= 3; $attempt++) {
            $this->from('/login')->post('/login', [
                'email' => $user->email,
                'password' => 'salah',
            ])->assertSessionHasErrors('email');
        }

        $this->assertSame(3, $user->fresh()->failed_login_attempts);
        $this->assertNotNull($user->fresh()->locked_until);

        $response = $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString('terkunci', session('errors')->first('email'));
        $this->assertGuest();

        $this->artisan('user:unlock', ['email' => $user->email])->assertSuccessful();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_ip_lockout_blocks_further_attempts_when_enabled(): void
    {
        Cache::flush();

        Setting::set('security.max_login_attempts', 2, 'security', 'integer');
        Setting::set('security.lockout_minutes', 15, 'security', 'integer');
        Setting::set('security.lockout_ip_enabled', true, 'security', 'boolean');
        Setting::set('security.captcha_enabled', false, 'security', 'boolean');

        $role = Role::query()->create([
            'slug' => 'user',
            'name' => 'User',
            'permissions' => ['dashboard.view'],
        ]);

        $user = User::factory()->forRole($role)->create(['password' => 'password']);

        for ($attempt = 1; $attempt <= 2; $attempt++) {
            $this->from('/login')->post('/login', [
                'email' => 'tidak-ada@example.com',
                'password' => 'salah',
            ])->assertSessionHasErrors('email');
        }

        $response = $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString('Terlalu banyak percobaan', session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_unlock_command_fails_for_unknown_email(): void
    {
        $this->artisan('user:unlock', ['email' => 'tidak-ada@example.com'])->assertFailed();
    }
}
