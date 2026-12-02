<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Services\TwoFactorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class TwoFactorHardeningTest extends TestCase
{
    use RefreshDatabase;

    private function user(): User
    {
        $role = Role::query()->create(['slug' => 'superadmin', 'name' => 'Superadmin', 'permissions' => [], 'is_protected' => true]);

        return User::factory()->forRole($role)->create();
    }

    public function test_reloading_setup_before_confirmation_shows_fresh_recovery_codes(): void
    {
        $user = $this->user();
        $service = app(TwoFactorService::class);

        $first = $service->begin($user)['codes'];
        $second = $service->begin($user->refresh())['codes'];

        $this->assertCount(8, $second);
        $this->assertNotSame($first, $second);
        // Kode dari tampilan pertama tidak boleh tetap berlaku.
        $this->assertNotContains(hash('sha256', $first[0]), $user->refresh()->two_factor_recovery_codes);
        $this->assertContains(hash('sha256', $second[0]), $user->two_factor_recovery_codes);
    }

    public function test_confirmed_user_does_not_get_codes_regenerated(): void
    {
        $user = $this->user();
        $service = app(TwoFactorService::class);
        $service->begin($user);
        $user->forceFill(['two_factor_confirmed_at' => now()])->saveQuietly();
        $hashes = $user->refresh()->two_factor_recovery_codes;

        $this->assertSame([], $service->begin($user)['codes']);
        $this->assertSame($hashes, $user->refresh()->two_factor_recovery_codes);
    }

    public function test_verify_without_secret_fails_instead_of_crashing(): void
    {
        $user = $this->user();
        $user->forceFill(['two_factor_challenge_expires_at' => now()->addMinutes(5)])->saveQuietly();

        $this->assertFalse(app(TwoFactorService::class)->verify($user, '123456'));
    }

    public function test_attempt_counter_blocks_after_five_wrong_codes(): void
    {
        Setting::set('security.max_login_attempts', 100, 'security', 'integer');
        $user = $this->user();
        $service = app(TwoFactorService::class);
        $service->begin($user);

        foreach (range(1, 5) as $ignored) {
            $this->assertFalse($service->verify($user->refresh(), '000000'));
        }

        // Percobaan ke-6 ditolak walau kodenya benar.
        $valid = app(Google2FA::class)->getCurrentOtp(decrypt($user->refresh()->two_factor_secret));
        $this->assertFalse($service->verify($user, $valid));
    }

    public function test_first_successful_verification_is_audited_as_enabled_once(): void
    {
        $user = $this->user();
        $service = app(TwoFactorService::class);
        $service->begin($user);
        $google = app(Google2FA::class);

        $this->assertTrue($service->verify($user->refresh(), $google->getCurrentOtp(decrypt($user->two_factor_secret))));
        $this->assertDatabaseHas('activity_log', ['description' => '2fa.enabled']);

        $user->forceFill(['two_factor_last_used_at' => null])->saveQuietly();
        $this->assertTrue($service->verify($user->refresh(), $google->getCurrentOtp(decrypt($user->two_factor_secret))));
        $this->assertSame(1, \DB::table('activity_log')->where('description', '2fa.enabled')->count());
    }

    private function otp(string $secret): string
    {
        // Kode untuk jendela 30 detik pada jam aplikasi (mengikuti freezeTime/travel).
        return app(Google2FA::class)->oathTotp($secret, intdiv(now()->getTimestamp(), 30));
    }

    public function test_next_window_code_is_accepted_after_the_first_successful_use(): void
    {
        $this->freezeTime();
        $user = $this->user();
        $service = app(TwoFactorService::class);
        $google = app(Google2FA::class);
        $service->begin($user);
        $secret = decrypt($user->refresh()->two_factor_secret);

        $this->assertTrue($service->verify($user, $this->otp($secret)));

        // Kode berikutnya (jendela 30 detik baru) harus lolos, kode yang sama tidak.
        $usedCode = $this->otp($secret);
        $this->travel(31)->seconds();
        $newCode = $this->otp($secret);

        $this->assertNotSame($usedCode, $newCode);
        $this->assertFalse($service->verify($user->refresh(), $usedCode));
        $this->assertTrue($service->verify($user->refresh(), $newCode));
        $this->assertFalse($service->verify($user->refresh(), $newCode));
    }

    public function test_totp_login_works_over_http_after_two_factor_was_enabled(): void
    {
        $this->freezeTime();
        $user = $this->user();
        $user->forceFill(['password' => 'password'])->save();
        $service = app(TwoFactorService::class);
        $google = app(Google2FA::class);
        $service->begin($user);
        $secret = decrypt($user->refresh()->two_factor_secret);
        $service->verify($user, $this->otp($secret));

        $this->travel(65)->seconds();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('two-factor.challenge'));
        $this->post('/two-factor/verify', ['code' => $this->otp($secret)])
            ->assertRedirect();

        $this->assertAuthenticatedAs($user);
    }
}
