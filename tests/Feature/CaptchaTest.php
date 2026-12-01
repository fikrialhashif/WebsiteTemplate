<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CaptchaTest extends TestCase
{
    use RefreshDatabase;

    private function enableCaptcha(): void
    {
        Setting::set('security.captcha_enabled', true, 'security', 'boolean');
        Setting::set('security.turnstile_site_key', 'site-key', 'security');
        Setting::set('security.turnstile_secret_key', 'secret-key', 'security', 'string', true);
    }

    private function user(): User
    {
        $role = Role::query()->create([
            'slug' => 'user',
            'name' => 'User',
            'permissions' => ['dashboard.view'],
        ]);

        return User::factory()->forRole($role)->create(['password' => 'password']);
    }

    public function test_valid_password_moves_to_captcha_step_before_login(): void
    {
        $this->enableCaptcha();
        $user = $this->user();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('login.captcha'));

        $this->assertGuest();

        $this->get('/login/captcha')
            ->assertOk()
            ->assertSee('cf-turnstile', false)
            ->assertSee('site-key');
    }

    public function test_valid_captcha_completes_login(): void
    {
        $this->enableCaptcha();
        $user = $this->user();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('login.captcha'));

        Http::fake([
            'challenges.cloudflare.com/*' => Http::response(['success' => true]),
        ]);

        $this->post('/login/captcha', [
            'cf-turnstile-response' => 'token-valid',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_invalid_captcha_keeps_user_logged_out(): void
    {
        $this->enableCaptcha();
        $user = $this->user();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('login.captcha'));

        Http::fake([
            'challenges.cloudflare.com/*' => Http::response(['success' => false]),
        ]);

        $this->from('/login/captcha')->post('/login/captcha', [
            'cf-turnstile-response' => 'token-invalid',
        ])->assertSessionHasErrors('cf-turnstile-response');

        $this->assertGuest();
    }
}
