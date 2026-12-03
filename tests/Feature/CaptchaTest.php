<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Services\CaptchaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CaptchaTest extends TestCase
{
    use RefreshDatabase;

    private function user(): User
    {
        $role = Role::query()->firstOrCreate(
            ['slug' => 'user'],
            ['name' => 'User', 'permissions' => ['dashboard.view']],
        );

        return User::factory()->forRole($role)->create(['password' => 'password']);
    }

    /**
     * Captcha aktif dan gambar sudah dimuat; kode jawaban dipaku agar bisa diuji.
     */
    private function loadCaptchaImage(string $code = 'ABCDE'): void
    {
        Setting::set('security.captcha_enabled', true, 'security', 'boolean');
        $this->partialMock(CaptchaService::class, fn ($mock) => $mock->shouldReceive('generateCode')->andReturn($code));

        $this->get(route('login.captcha.image'))->assertOk();
    }

    /**
     * @return array<string, string>
     */
    private function credentials(User $user, string $captcha): array
    {
        return ['email' => $user->email, 'password' => 'password', 'captcha' => $captcha];
    }

    public function test_captcha_field_forces_uppercase_input(): void
    {
        Setting::set('security.captcha_enabled', true, 'security', 'boolean');

        $html = $this->get('/login')->assertOk()->getContent();
        preg_match('/<input[^>]*name="captcha"[^>]*>/', $html, $input);

        $this->assertStringContainsString('uppercase', $input[0]);
        $this->assertStringContainsString('this.value = this.value.toUpperCase()', $input[0]);
    }

    public function test_login_card_contains_the_captcha_when_enabled_and_no_extra_page(): void
    {
        $this->get('/login')->assertOk()->assertDontSee('name="captcha"', false);

        Setting::set('security.captcha_enabled', true, 'security', 'boolean');

        $this->get('/login')
            ->assertOk()
            ->assertSee('name="captcha"', false)
            ->assertSee(route('login.captcha.image'), false)
            ->assertDontSee('cloudflare', false);

        $this->get('/login/captcha')->assertNotFound();
    }

    public function test_login_without_captcha_setting_needs_no_captcha_field(): void
    {
        $user = $this->user();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_image_is_a_png_that_is_never_cached_and_only_exists_when_enabled(): void
    {
        $this->get(route('login.captcha.image'))->assertRedirect(route('login'));

        Setting::set('security.captcha_enabled', true, 'security', 'boolean');
        $response = $this->get(route('login.captcha.image'))->assertOk();

        $this->assertSame('image/png', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertSame("\x89PNG", substr($response->getContent(), 0, 4));
    }

    public function test_correct_password_and_captcha_logs_in_ignoring_case(): void
    {
        $user = $this->user();
        $this->loadCaptchaImage('ABCDE');

        $this->post('/login', $this->credentials($user, 'abcde'))->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_captcha_is_rejected_before_the_password_is_checked(): void
    {
        $user = $this->user();
        $this->loadCaptchaImage('ABCDE');

        $this->from('/login')->post('/login', $this->credentials($user, 'ZZZZZ'))
            ->assertSessionHasErrors('captcha')
            ->assertSessionDoesntHaveErrors('email');

        // Password tidak diperiksa: tidak ada hitungan gagal login dan tidak ada log login.failed.
        $this->assertSame(0, $user->fresh()->failed_login_attempts);
        $this->assertDatabaseMissing('activity_log', ['description' => 'login.failed']);
        $this->assertDatabaseHas('activity_log', ['description' => 'login.captcha_failed']);
        $this->assertGuest();
    }

    public function test_wrong_password_with_correct_captcha_gives_the_generic_error(): void
    {
        $user = $this->user();
        $this->loadCaptchaImage('ABCDE');

        $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'salah', 'captcha' => 'ABCDE'])
            ->assertSessionHasErrors(['email' => 'Email atau kata sandi salah.'])
            ->assertSessionDoesntHaveErrors('captcha');
        $this->assertGuest();
    }

    public function test_missing_captcha_is_rejected_and_code_is_single_use(): void
    {
        $user = $this->user();
        $this->loadCaptchaImage('ABCDE');

        $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('captcha');

        // Gambar yang sama tidak bisa dipakai lagi setelah satu percobaan.
        $this->from('/login')->post('/login', $this->credentials($user, 'ABCDE'))
            ->assertSessionHasErrors('captcha');
        $this->assertGuest();
    }

    public function test_expired_or_never_issued_captcha_is_rejected(): void
    {
        $user = $this->user();
        Setting::set('security.captcha_enabled', true, 'security', 'boolean');

        $this->from('/login')->post('/login', $this->credentials($user, 'ABCDE'))->assertSessionHasErrors('captcha');

        $this->loadCaptchaImage('ABCDE');
        $this->travel(6)->minutes();

        $this->from('/login')->post('/login', $this->credentials($user, 'ABCDE'))->assertSessionHasErrors('captcha');
        $this->assertGuest();
    }

    public function test_generated_code_uses_only_unambiguous_characters(): void
    {
        $service = app(CaptchaService::class);

        for ($i = 0; $i < 50; $i++) {
            $this->assertMatchesRegularExpression('/^[ACDEFHJKLMNPRTUVWXY34679]{5}$/', $service->generateCode());
        }
    }

    public function test_image_renderer_returns_a_png_of_fixed_size(): void
    {
        $size = getimagesizefromstring(app(CaptchaService::class)->image('ABCDE'));

        $this->assertSame(IMAGETYPE_PNG, $size[2]);
        $this->assertSame([180, 60], [$size[0], $size[1]]);
    }
}
