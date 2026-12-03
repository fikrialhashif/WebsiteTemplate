<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginUiTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_warns_about_caps_lock_and_shows_a_loading_state(): void
    {
        $html = $this->get('/login')->assertOk()->getContent();

        $this->assertStringContainsString('data-capslock-warning', $html);
        $this->assertStringContainsString('Caps Lock aktif', $html);
        $this->assertStringContainsString('data-login-submit', $html);
        $this->assertStringContainsString('Memproses', $html);
        $this->assertStringNotContainsString("classList.add('opacity-70')", $html);
    }

    public function test_captcha_image_can_be_refreshed_with_a_button_and_by_clicking_it(): void
    {
        Setting::set('security.captcha_enabled', true, 'security', 'boolean');

        $html = $this->get('/login')->assertOk()->getContent();

        $this->assertStringContainsString('data-captcha-refresh', $html);
        $this->assertStringContainsString('data-captcha-image', $html);
        $this->assertStringContainsString('Muat gambar baru', $html);
    }
}
