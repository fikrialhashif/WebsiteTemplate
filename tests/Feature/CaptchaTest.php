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
     * Captcha aktif dan password sudah benar; kode jawaban dipaku agar bisa diuji.
     */
    private function startCaptchaStep(string $code = 'ABCDE'): User
    {
        Setting::set('security.captcha_enabled', true, 'security', 'boolean');
        $this->partialMock(CaptchaService::class, fn ($mock) => $mock->shouldReceive('generateCode')->andReturn($code));

        $user = $this->user();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('login.captcha'));
        $this->assertGuest();

        // Gambar dimuat browser; saat itulah kode dibuat dan disimpan di sesi.
        $this->get(route('login.captcha.image'))->assertOk();

        return $user;
    }

    public function test_captcha_step_is_local_and_has_no_external_script(): void
    {
        Setting::set('security.captcha_enabled', true, 'security', 'boolean');
        $user = $this->user();
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        $this->get('/login/captcha')
            ->assertOk()
            ->assertSee(route('login.captcha.image'), false)
            ->assertDontSee('cloudflare', false)
            ->assertDontSee('turnstile', false);
    }

    public function test_image_is_a_png_that_is_never_cached_and_needs_the_password_step(): void
    {
        $this->get(route('login.captcha.image'))->assertRedirect(route('login'));

        Setting::set('security.captcha_enabled', true, 'security', 'boolean');
        $user = $this->user();
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        $response = $this->get(route('login.captcha.image'))->assertOk();

        $this->assertSame('image/png', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertSame("\x89PNG", substr($response->getContent(), 0, 4));
    }

    public function test_correct_answer_completes_login_ignoring_case(): void
    {
        $user = $this->startCaptchaStep('ABCDE');

        $this->post('/login/captcha', ['captcha' => 'abcde'])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_answer_keeps_user_logged_out_and_burns_the_code(): void
    {
        $this->startCaptchaStep('ABCDE');

        $this->from('/login/captcha')->post('/login/captcha', ['captcha' => 'ZZZZZ'])
            ->assertSessionHasErrors('captcha');
        $this->assertGuest();

        // Kode yang sama tidak boleh dicoba lagi tanpa gambar baru.
        $this->from('/login/captcha')->post('/login/captcha', ['captcha' => 'ABCDE'])
            ->assertSessionHasErrors('captcha');
        $this->assertGuest();
        $this->assertDatabaseHas('activity_log', ['description' => 'login.captcha_failed']);
    }

    public function test_answer_without_an_image_or_after_expiry_is_rejected(): void
    {
        Setting::set('security.captcha_enabled', true, 'security', 'boolean');
        $user = $this->user();
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        $this->from('/login/captcha')->post('/login/captcha', ['captcha' => 'ABCDE'])
            ->assertSessionHasErrors('captcha');

        $this->startCaptchaStep('ABCDE');
        $this->travel(6)->minutes();

        $this->from('/login/captcha')->post('/login/captcha', ['captcha' => 'ABCDE'])
            ->assertSessionHasErrors('captcha');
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
        $png = app(CaptchaService::class)->image('ABCDE');
        $size = getimagesizefromstring($png);

        $this->assertSame(IMAGETYPE_PNG, $size[2]);
        $this->assertSame([180, 60], [$size[0], $size[1]]);
    }
}
