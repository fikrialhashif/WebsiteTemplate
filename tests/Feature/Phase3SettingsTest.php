<?php

namespace Tests\Feature;

use App\Models\NotificationSetting;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Support\NotificationGate;
use App\Support\Theme;
use Database\Seeders\NotificationSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TestSystemNotification extends Notification
{
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject('Test');
    }
}

class Phase3SettingsTest extends TestCase
{
    use RefreshDatabase;

    private function superAdmin(): User
    {
        $role = Role::query()->create([
            'slug' => 'superadmin',
            'name' => 'Superadmin',
            'permissions' => [],
            'is_protected' => true,
        ]);

        return User::factory()->forRole($role)->create();
    }

    public function test_branding_name_and_logo_can_be_updated(): void
    {
        Storage::fake('branding');

        $admin = $this->superAdmin();
        $logo = UploadedFile::fake()->image('logo.png', 200, 200);

        $this->actingAs($admin)->put('/admin/settings/branding', [
            'app_name' => 'Portal Baru',
            'logo' => $logo,
        ])->assertRedirect()->assertSessionHas('status');

        $this->assertSame('Portal Baru', Setting::get('branding.app_name'));

        $path = Setting::get('branding.logo_path');

        $this->assertNotNull($path);
        Storage::disk('branding')->assertExists($path);

        $this->actingAs($admin)->get('/dashboard')
            ->assertOk()
            ->assertSee('Portal Baru');
    }

    public function test_branding_logo_can_be_removed(): void
    {
        Storage::fake('branding');

        $admin = $this->superAdmin();
        Storage::disk('branding')->put('logos/logo.png', 'fake');
        Setting::set('branding.logo_path', 'logos/logo.png', 'branding');

        $this->actingAs($admin)->put('/admin/settings/branding', [
            'app_name' => 'Portal Baru',
            'remove_logo' => '1',
        ])->assertRedirect();

        $this->assertNull(Setting::get('branding.logo_path'));
        Storage::disk('branding')->assertMissing('logos/logo.png');
    }

    public function test_notification_settings_can_toggle_global_and_per_module(): void
    {
        $this->seed(NotificationSettingSeeder::class);

        $admin = $this->superAdmin();

        $this->actingAs($admin)->put('/admin/settings/notifications', [
            'modules' => ['system' => '1'],
        ])->assertRedirect()->assertSessionHas('status');

        $this->assertFalse(NotificationSetting::effectiveEmailEnabled());
        $this->assertFalse(NotificationSetting::effectiveEmailEnabled('system'));

        $this->actingAs($admin)->put('/admin/settings/notifications', [
            'global' => '1',
            'modules' => ['system' => '1'],
        ])->assertRedirect();

        $this->assertTrue(NotificationSetting::effectiveEmailEnabled());
        $this->assertTrue(NotificationSetting::effectiveEmailEnabled('system'));
    }

    public function test_notification_gate_obeys_global_and_module_switches(): void
    {
        NotificationFacade::fake();
        $admin = $this->superAdmin();
        $notification = new TestSystemNotification;

        $this->seed(NotificationSettingSeeder::class);
        $this->actingAs($admin)->put('/admin/settings/notifications', ['modules' => []]);
        $this->assertFalse(NotificationGate::send($admin, $notification, 'system'));
        NotificationFacade::assertNothingSent();

        $this->actingAs($admin)->put('/admin/settings/notifications', ['global' => '1', 'modules' => []]);
        $this->assertFalse(NotificationGate::send($admin, $notification, 'system'));
        NotificationFacade::assertNothingSent();

        $this->actingAs($admin)->put('/admin/settings/notifications', ['global' => '1', 'modules' => ['system' => '1']]);
        $this->assertTrue(NotificationGate::send($admin, $notification, 'system'));
        NotificationFacade::assertSentTo($admin, TestSystemNotification::class);
    }

    public function test_notification_gate_rejects_unknown_module(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        NotificationGate::send($this->superAdmin(), new TestSystemNotification, 'auth');
    }

    public function test_theme_settings_validate_values_and_render_variables(): void
    {
        $admin = $this->superAdmin();

        $this->actingAs($admin)->put('/admin/settings/theme', [
            'primary' => '#123456',
            'secondary' => '#abcdef',
            'radius' => '0.75rem',
            'mode' => 'dark',
        ])->assertRedirect();

        $this->assertSame('#123456', Setting::get('theme.primary'));
        $this->assertSame('0.75rem', Setting::get('theme.radius'));
        $this->actingAs($admin)->get('/dashboard')
            ->assertSee('html:root', false)
            ->assertSee('--primary: #123456', false)
            ->assertSee('--primary-50:', false)
            ->assertSee('html.dark', false)
            ->assertSee("serverTheme = 'dark'", false);

        $this->app['auth']->logout();
        $this->get('/login')
            ->assertSee('--primary: #123456', false)
            ->assertSee('--secondary: #abcdef', false);

        $this->actingAs($admin)->put('/admin/settings/theme', [
            'primary' => '#12345',
            'secondary' => '#abcdef',
            'radius' => '3rem',
            'mode' => 'system',
        ])->assertSessionHasErrors(['primary', 'radius']);
    }

    public function test_theme_helpers_generate_scale_and_foreground(): void
    {
        $scale = Theme::scale('#123456');

        $this->assertCount(19, $scale);
        $this->assertArrayHasKey(50, $scale);
        $this->assertArrayHasKey(950, $scale);
        $this->assertSame('#ffffff', Theme::foreground('#123456'));
        $this->assertSame('#17202a', Theme::foreground('#ffffff'));
        $this->expectException(\InvalidArgumentException::class);
        Theme::validateHex('#12345');
    }

    public function test_corrupt_theme_settings_fall_back_to_defaults(): void
    {
        Setting::set('theme.primary', 'bad', 'theme');
        Setting::set('theme.secondary', '#12', 'theme');
        Setting::set('theme.radius', '0rem', 'theme');
        Setting::set('theme.mode', 'invalid', 'theme');

        $theme = Theme::settings();

        $this->assertSame('#0f766e', $theme['primary']);
        $this->assertSame('#d97706', $theme['secondary']);
        $this->assertSame('0.75rem', $theme['radius']);
        $this->assertSame('system', $theme['mode']);
    }

    public function test_settings_page_renders_branding_and_notification_forms(): void
    {
        $this->seed(NotificationSettingSeeder::class);

        $admin = $this->superAdmin();

        // Halaman Pengaturan dipecah per ranah: tiap form kini punya halaman sendiri.
        $this->actingAs($admin)->get(route('admin.settings.index'))->assertOk()->assertSee('Identitas sistem');
        $this->actingAs($admin)->get(route('admin.appearance.index'))->assertOk()->assertSee('value="0.75rem"', false);
        $this->actingAs($admin)->get(route('admin.notifications.index'))->assertOk()
            ->assertSee('Notifikasi email')
            ->assertSee('Sistem');
    }

    public function test_saving_theme_does_not_store_unused_color_scales(): void
    {
        Theme::save(['primary' => '#112233', 'secondary' => '#445566', 'radius' => '0.5rem', 'mode' => 'dark']);

        $this->assertSame('#112233', Setting::get('theme.primary'));
        $this->assertNull(Setting::query()->where('key', 'like', 'theme.%_scale')->first());
    }
}
