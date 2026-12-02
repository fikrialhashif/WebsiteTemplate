<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountUiTest extends TestCase
{
    use RefreshDatabase;

    private function user(array $attributes = []): User
    {
        $role = Role::query()->create(['slug' => 'akun-'.uniqid(), 'name' => 'Operator Akun', 'permissions' => ['dashboard.view']]);

        return User::factory()->forRole($role)->create($attributes);
    }

    public function test_account_security_shows_profile_and_two_factor_status(): void
    {
        $user = $this->user(['name' => 'Budi Santoso', 'last_login_at' => now()->subHour()]);

        $html = $this->actingAs($user)->get(route('account.security'))->assertOk()->getContent();

        $this->assertStringContainsString('Budi Santoso', $html);
        $this->assertStringContainsString('Operator Akun', $html);
        $this->assertStringContainsString('data-2fa-status="off"', $html);
        $this->assertStringContainsString('Belum aktif', $html);

        $user->forceFill(['two_factor_confirmed_at' => now()])->save();

        $enabled = $this->actingAs($user)->get(route('account.security'))->assertOk()->getContent();
        $this->assertStringContainsString('data-2fa-status="on"', $enabled);
        $this->assertStringContainsString('data-confirm="Nonaktifkan 2FA', $enabled);
    }

    public function test_password_forms_have_a_strength_meter_visibility_toggle_and_match_hint(): void
    {
        $change = $this->actingAs($this->user())->get(route('password.change'))->assertOk()->getContent();

        $this->assertStringContainsString('data-password-meter', $change);
        $this->assertStringContainsString('name="password_confirmation"', $change);
        $this->assertStringContainsString('Kata sandi cocok', $change);
        $this->assertStringContainsString('Minimal 8 karakter', $change);

        auth()->logout();
        $reset = $this->get(route('password.reset', ['token' => 'abc', 'email' => 'a@b.test']))->assertOk()->getContent();
        $this->assertStringContainsString('data-password-meter', $reset);
    }

    public function test_two_factor_forms_use_numeric_code_input(): void
    {
        $user = $this->user();
        $user->forceFill(['two_factor_confirmed_at' => now(), 'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP')])->save();

        // Tantangan 2FA: sesi login menunggu verifikasi.
        $this->withSession(['login.two_factor_user_id' => $user->id, 'login.two_factor_expires_at' => now()->addMinutes(5)->getTimestamp()])
            ->get(route('two-factor.challenge'))
            ->assertOk()
            ->assertSee('autocomplete="one-time-code"', false)
            ->assertSee('Pakai kode pemulihan', false);
    }

    public function test_sidebar_stays_fixed_on_desktop_while_the_page_scrolls(): void
    {
        $html = $this->actingAs($this->user())->get(route('dashboard'))->assertOk()->getContent();

        preg_match('/<aside\s+class="([^"]*)"/', $html, $match);

        $this->assertStringContainsString('lg:sticky', $match[1]);
        $this->assertStringContainsString('lg:top-0', $match[1]);
        $this->assertStringContainsString('lg:h-screen', $match[1]);
        $this->assertStringNotContainsString('lg:static', $match[1]);
    }
}
