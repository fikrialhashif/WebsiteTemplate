<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Services\CaptchaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class CaptchaSettingsTest extends TestCase
{
    use RefreshDatabase;

    private function superAdmin(): User
    {
        $role = Role::query()->create(['slug' => 'superadmin', 'name' => 'Superadmin', 'permissions' => [], 'is_protected' => true]);

        return User::factory()->forRole($role)->create();
    }

    public function test_captcha_can_be_toggled_and_the_change_is_audited(): void
    {
        $admin = $this->superAdmin();

        $this->actingAs($admin)->put('/admin/settings/captcha', ['captcha_enabled' => '1'])
            ->assertSessionHasNoErrors();
        $this->assertTrue((bool) Setting::get('security.captcha_enabled'));

        $this->actingAs($admin)->put('/admin/settings/captcha', [])->assertSessionHasNoErrors();
        $this->assertFalse((bool) Setting::get('security.captcha_enabled'));

        $log = Activity::query()->where('description', 'settings.captcha.updated')->latest('id')->firstOrFail();
        $this->assertTrue($log->properties['old']['enabled']);
        $this->assertFalse($log->properties['enabled']);
    }

    public function test_settings_page_has_no_turnstile_fields(): void
    {
        $this->actingAs($this->superAdmin())->get(route('admin.security.index'))
            ->assertOk()
            ->assertSee('Captcha saat masuk')
            ->assertDontSee('Turnstile')
            ->assertDontSee('secret key');
    }

    public function test_regular_admin_cannot_change_captcha_settings(): void
    {
        $role = Role::query()->create(['slug' => 'admin', 'name' => 'Admin', 'permissions' => ['settings.view', 'settings.update'], 'is_protected' => false]);
        $admin = User::factory()->forRole($role)->create();

        $this->actingAs($admin)->put('/admin/settings/captcha', ['captcha_enabled' => '1'])
            ->assertForbidden();
    }

    public function test_captcha_cannot_be_enabled_when_the_server_cannot_draw_images(): void
    {
        $this->partialMock(CaptchaService::class, fn ($mock) => $mock->shouldReceive('available')->andReturn(false));

        $this->actingAs($this->superAdmin())->put('/admin/settings/captcha', ['captcha_enabled' => '1'])
            ->assertSessionHasErrors('captcha');
        $this->assertFalse((bool) Setting::get('security.captcha_enabled'));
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

    public function test_obsolete_turnstile_settings_are_removed_by_migration(): void
    {
        Setting::set('security.turnstile_site_key', 'lama', 'security');
        Setting::set('security.turnstile_secret_key', 'lama', 'security', 'string', true);

        (include database_path('migrations/2026_12_03_000000_delete_turnstile_settings.php'))->up();

        $this->assertSame(0, Setting::query()->where('key', 'like', 'security.turnstile_%')->count());
    }
}
