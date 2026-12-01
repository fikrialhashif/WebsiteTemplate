<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_secret_values_are_encrypted_at_rest(): void
    {
        Setting::set('mail.password', 'rahasia', 'mail', 'string', true);

        $row = DB::table('settings')->where('key', 'mail.password')->first();

        $this->assertNotSame('rahasia', $row->value);
        $this->assertSame('rahasia', Setting::get('mail.password'));
    }

    public function test_values_are_cast_to_their_declared_type(): void
    {
        Setting::set('security.captcha_enabled', true, 'security', 'boolean');
        Setting::set('security.lockout_minutes', 15, 'security', 'integer');

        $this->assertTrue(Setting::get('security.captcha_enabled'));
        $this->assertSame(15, Setting::get('security.lockout_minutes'));
    }

    public function test_missing_settings_return_the_default(): void
    {
        $this->assertNull(Setting::get('missing.key'));
        $this->assertSame('fallback', Setting::get('missing.key', 'fallback'));
    }
}
