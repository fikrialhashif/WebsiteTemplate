<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\MenuSeeder;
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

    public function test_settings_page_shows_the_specific_validation_error(): void
    {
        $role = Role::query()->create(['slug' => 'sec', 'name' => 'Sec', 'permissions' => ['dashboard.view', 'settings.view', 'security.update']]);
        $user = User::factory()->forRole($role)->create();

        $this->actingAs($user)->from(route('admin.settings.index'))
            ->put(route('admin.settings.lockout'), ['max_login_attempts' => 1, 'lockout_minutes' => 15]);

        $this->actingAs($user)->get(route('admin.settings.index'))
            ->assertSee('Periksa kembali nilai pengaturan:')
            ->assertSee('Batas percobaan gagal');
    }

    public function test_settings_page_links_to_active_sessions(): void
    {
        $this->seed(MenuSeeder::class);
        $role = Role::query()->create(['slug' => 'settings-viewer', 'name' => 'Viewer', 'permissions' => ['dashboard.view', 'settings.view']]);
        $user = User::factory()->forRole($role)->create();

        // Sesi aktif kini ada di grup Keamanan pada sidebar, bukan kartu di halaman Pengaturan.
        $this->actingAs($user)->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee(route('admin.sessions.index'), false)
            ->assertSee('data-menu-slug="sessions"', false);
    }

    public function test_settings_are_loaded_with_one_query_and_refreshed_after_save(): void
    {
        Setting::set('demo.a', '1');
        Setting::set('demo.b', '2');
        app()->forgetInstance('settings.cache');

        DB::enableQueryLog();
        Setting::get('demo.a');
        Setting::get('demo.b');
        Setting::get('demo.missing');
        $this->assertCount(1, DB::getQueryLog());

        Setting::set('demo.a', 'baru');
        $this->assertSame('baru', Setting::get('demo.a'));
        Setting::query()->where('key', 'demo.a')->first()->delete();
        $this->assertNull(Setting::get('demo.a'));
    }
}
