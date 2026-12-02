<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsAuditTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $role = Role::query()->create([
            'slug' => 'settings-admin',
            'name' => 'Settings Admin',
            'permissions' => ['dashboard.view', 'settings.view', 'settings.update', 'security.update'],
        ]);

        return User::factory()->forRole($role)->create();
    }

    private function logged(string $description): array
    {
        $activity = Activity::query()->where('description', $description)->latest('id')->first();
        $this->assertNotNull($activity, "Log {$description} tidak ada; ada: ".Activity::query()->pluck('description')->implode(', '));

        return $activity->properties->toArray();
    }

    public function test_setting_changes_log_previous_values(): void
    {
        $admin = $this->admin();
        Setting::set('security.max_login_attempts', 5, 'security', 'integer');
        Setting::set('security.lockout_minutes', 15, 'security', 'integer');
        Setting::set('security.lockout_ip_enabled', false, 'security', 'boolean');
        Setting::set('system.maintenance_mode', false, 'system', 'boolean');
        Setting::set('branding.app_name', 'Nama Lama', 'branding');
        Setting::set('theme.primary', '#112233', 'theme');
        Setting::set('security.captcha_enabled', false, 'security', 'boolean');

        $this->actingAs($admin)->put(route('admin.settings.lockout'), [
            'max_login_attempts' => 7, 'lockout_minutes' => 30, 'lockout_ip_enabled' => 1,
        ])->assertSessionHasNoErrors();
        $lockout = $this->logged('settings.lockout.updated');
        $this->assertEquals(['max_login_attempts' => 5, 'lockout_minutes' => 15, 'lockout_ip_enabled' => false], $lockout['old']);
        $this->assertSame(7, $lockout['max_login_attempts']);

        $this->actingAs($admin)->put(route('admin.settings.branding'), ['app_name' => 'Nama Baru'])->assertSessionHasNoErrors();
        $this->assertSame(['app_name' => 'Nama Lama'], $this->logged('settings.branding.updated')['old']);

        $this->actingAs($admin)->put(route('admin.settings.theme'), [
            'primary' => '#445566', 'secondary' => '#778899', 'radius' => '0.5rem', 'mode' => 'dark',
        ])->assertSessionHasNoErrors();
        $this->assertSame('#112233', $this->logged('settings.theme.updated')['old']['primary']);

        $this->actingAs($admin)->put(route('admin.settings.captcha'), ['captcha_enabled' => 0, 'turnstile_site_key' => 'kunci-baru']);
        $this->assertFalse($this->logged('settings.captcha.updated')['old']['enabled']);

        $this->actingAs($admin)->put(route('admin.settings.notifications'), ['global' => 0])->assertSessionHasNoErrors();
        $this->assertArrayHasKey('global', $this->logged('settings.notifications.updated')['old']);

        // Terakhir: maintenance mode memblokir admin non-superadmin.
        $this->actingAs($admin)->put(route('admin.settings.maintenance'), ['maintenance_mode' => 1]);
        $this->assertSame(['enabled' => false], $this->logged('settings.maintenance.updated')['old']);
    }
}
