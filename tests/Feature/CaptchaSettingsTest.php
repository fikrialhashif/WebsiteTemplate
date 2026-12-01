<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class CaptchaSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_captcha_settings_store_secret_encrypted_and_hide_it(): void
    {
        $role = Role::query()->create([
            'slug' => 'superadmin',
            'name' => 'Superadmin',
            'permissions' => [],
            'is_protected' => true,
        ]);
        $admin = User::factory()->forRole($role)->create();

        $this->actingAs($admin)->put('/admin/settings/captcha', [
            'captcha_enabled' => '1',
            'turnstile_site_key' => 'site-key',
            'turnstile_secret_key' => 'secret-key',
        ])->assertRedirect();

        $this->assertTrue((bool) Setting::get('security.captcha_enabled'));
        $this->assertSame('secret-key', Setting::get('security.turnstile_secret_key'));
        $this->assertNotSame('secret-key', Setting::query()->where('key', 'security.turnstile_secret_key')->value('value'));
        $this->actingAs($admin)->get('/admin/settings')->assertDontSee('secret-key');
    }

    public function test_regular_admin_cannot_change_captcha_settings(): void
    {
        $role = Role::query()->create(['slug' => 'admin', 'name' => 'Admin', 'permissions' => ['settings.view', 'settings.update'], 'is_protected' => false]);
        $admin = User::factory()->forRole($role)->create();

        $this->actingAs($admin)->put('/admin/settings/captcha', ['captcha_enabled' => '1'])
            ->assertForbidden();
    }

    public function test_captcha_cannot_enable_without_keys(): void
    {
        $role = Role::query()->create(['slug' => 'superadmin', 'name' => 'Superadmin', 'permissions' => [], 'is_protected' => true]);
        $admin = User::factory()->forRole($role)->create();

        $this->actingAs($admin)->put('/admin/settings/captcha', ['captcha_enabled' => '1'])
            ->assertSessionHasErrors('captcha');
        $this->assertFalse((bool) Setting::get('security.captcha_enabled'));
    }

    public function test_captcha_connection_test_fails_without_secret(): void
    {
        $role = Role::query()->create(['slug' => 'superadmin', 'name' => 'Superadmin', 'permissions' => [], 'is_protected' => true]);
        $admin = User::factory()->forRole($role)->create();

        $this->actingAs($admin)->post('/admin/settings/captcha/test')
            ->assertSessionHas('error', 'Koneksi Turnstile gagal.');
    }

    public function test_emergency_command_disables_captcha(): void
    {
        Setting::set('security.captcha_enabled', true, 'security', 'boolean');

        $this->artisan('captcha:disable')->assertSuccessful();

        $this->assertFalse((bool) Setting::get('security.captcha_enabled'));
        $this->assertDatabaseHas('activity_log', ['description' => 'captcha.disabled']);
        $activity = Activity::query()->where('description', 'captcha.disabled')->firstOrFail();
        $this->assertSame('System', $activity->properties['actor']);
    }
}
