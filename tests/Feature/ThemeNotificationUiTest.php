<?php

namespace Tests\Feature;

use App\Enums\Permission;
use App\Models\NotificationSetting;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\NotificationSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ThemeNotificationUiTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $role = Role::query()->create([
            'slug' => 'tn-'.uniqid(), 'name' => 'TN',
            'permissions' => [Permission::DashboardView->value, Permission::SettingsView->value, Permission::SettingsUpdate->value],
        ]);

        return User::factory()->forRole($role)->create();
    }

    public function test_appearance_page_has_live_preview_presets_and_mode_choices(): void
    {
        $html = $this->actingAs($this->admin())->get(route('admin.appearance.index'))->assertOk()->getContent();

        $this->assertStringContainsString('data-theme-preview', $html);
        $this->assertSame(3, substr_count($html, 'name="mode"'));
        $this->assertStringContainsString('type="range"', $html);
        $this->assertStringContainsString('name="radius"', $html);
        $this->assertStringContainsString('data-preset=', $html);
        $this->assertStringContainsString('Pratinjau langsung', $html);
    }

    public function test_theme_form_still_saves_values_in_the_server_format(): void
    {
        $this->actingAs($this->admin())->put(route('admin.settings.theme'), [
            'primary' => '#4f46e5', 'secondary' => '#f59e0b', 'radius' => '1.25rem', 'mode' => 'dark',
        ])->assertSessionHasNoErrors();

        $this->assertSame('1.25rem', Setting::get('theme.radius'));
        $this->assertSame('dark', Setting::get('theme.mode'));
    }

    public function test_notification_page_uses_switches_and_greys_modules_when_global_is_off(): void
    {
        $this->seed(NotificationSettingSeeder::class);

        $html = $this->actingAs($this->admin())->get(route('admin.notifications.index'))->assertOk()->getContent();

        $this->assertStringContainsString('name="global"', $html);
        $this->assertGreaterThanOrEqual(2, substr_count($html, 'role="switch"'));
        $this->assertStringContainsString('x-data="{ global:', $html);
        $this->assertStringContainsString('data-track', $html);
    }

    public function test_notification_page_lists_example_modules_that_can_be_toggled_individually(): void
    {
        $this->seed(NotificationSettingSeeder::class);

        $html = $this->actingAs($this->admin())->get(route('admin.notifications.index'))->assertOk()->getContent();

        foreach (['Sistem', 'Keamanan', 'Akun'] as $label) {
            $this->assertStringContainsString($label, $html);
        }
        $this->assertGreaterThanOrEqual(4, substr_count($html, 'role="switch"'));

        $this->actingAs($this->admin())->put(route('admin.settings.notifications'), ['global' => 1, 'modules' => ['system' => 1, 'security' => 0, 'account' => 1]])
            ->assertSessionHasNoErrors();

        $this->assertFalse(NotificationSetting::effectiveEmailEnabled('security'));
        $this->assertTrue(NotificationSetting::effectiveEmailEnabled('account'));
    }
}
