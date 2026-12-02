<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NotificationSetting;
use App\Models\Role;
use App\Models\Setting;
use App\Services\TurnstileService;
use App\Support\Audit;
use App\Support\Branding;
use App\Support\Theme;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(): View
    {
        $global = NotificationSetting::query()->whereNull('module')->value('email_enabled');

        $modules = collect(config('notifications.modules', []))
            ->map(fn (string $label, string $module): array => [
                'module' => $module,
                'label' => $label,
                'enabled' => (bool) (NotificationSetting::query()
                    ->where('module', $module)
                    ->value('email_enabled') ?? true),
            ])
            ->values();

        return view('admin.settings.index', [
            'appName' => Branding::name(),
            'logoUrl' => Branding::logoUrl(),
            'globalEmailEnabled' => $global === null ? true : (bool) $global,
            'notificationModules' => $modules,
            'theme' => Theme::settings(),
            'captchaEnabled' => (bool) Setting::get('security.captcha_enabled', false),
            'turnstileSiteKey' => (string) Setting::get('security.turnstile_site_key', ''),
            'turnstileSecretConfigured' => filled(Setting::get('security.turnstile_secret_key')),
            'maxLoginAttempts' => (int) Setting::get('security.max_login_attempts', 5),
            'lockoutMinutes' => (int) Setting::get('security.lockout_minutes', 15),
            'lockoutIpEnabled' => (bool) Setting::get('security.lockout_ip_enabled', false),
            'maintenanceMode' => (bool) Setting::get('system.maintenance_mode', false),
            'roles' => Role::query()->orderBy('name')->get(['slug', 'name']),
            'twoFactorRoles' => (array) Setting::get('security.two_factor_required_roles', []),
        ]);
    }

    public function updateTwoFactor(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'roles' => ['nullable', 'array'],
            'roles.*' => ['string', Rule::exists('roles', 'slug')],
        ]);

        $roles = array_values(array_unique($validated['roles'] ?? []));
        $old = (array) Setting::get('security.two_factor_required_roles', []);

        Setting::set('security.two_factor_required_roles', $roles, 'security', 'json');

        Audit::log('settings.two_factor.updated', [
            'old' => ['roles' => $old],
            'roles' => $roles,
        ]);

        return back()->with('status', __('Role yang wajib 2FA diperbarui.'));
    }

    public function updateTheme(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'primary' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'secondary' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'radius' => ['required', function (string $attribute, mixed $value, \Closure $fail): void {
                try {
                    Theme::validateRadius((string) $value);
                } catch (\InvalidArgumentException $exception) {
                    $fail($exception->getMessage());
                }
            }],
            'mode' => ['required', 'in:light,dark,system'],
        ]);

        $before = Theme::settings();

        Theme::save($validated);

        Audit::log('settings.theme.updated', [
            'old' => [
                'primary' => $before['primary'],
                'secondary' => $before['secondary'],
                'radius' => $before['radius'],
                'mode' => $before['mode'],
            ],
            'primary' => $validated['primary'],
            'secondary' => $validated['secondary'],
            'radius' => $validated['radius'],
            'mode' => $validated['mode'],
        ]);

        return back()->with('status', __('Tema berhasil diperbarui.'));
    }

    public function updateCaptcha(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'captcha_enabled' => ['nullable', 'boolean'],
            'turnstile_site_key' => ['nullable', 'string', 'max:255'],
            'turnstile_secret_key' => ['nullable', 'string', 'max:255'],
        ]);

        $enabled = $request->boolean('captcha_enabled');
        $siteKey = $validated['turnstile_site_key'] ?? '';
        $secret = $validated['turnstile_secret_key'] ?? null;
        $hasSecret = filled($secret) || filled(Setting::get('security.turnstile_secret_key'));

        if ($enabled && (blank($siteKey) || ! $hasSecret)) {
            return back()->withErrors(['captcha' => __('Captcha tidak dapat diaktifkan tanpa site key dan secret key.')]);
        }

        $old = [
            'enabled' => (bool) Setting::get('security.captcha_enabled', false),
            'site_key' => (string) Setting::get('security.turnstile_site_key', ''),
        ];

        Setting::set('security.captcha_enabled', $enabled, 'security', 'boolean');
        Setting::set('security.turnstile_site_key', $siteKey, 'security');

        if (filled($validated['turnstile_secret_key'] ?? null)) {
            Setting::set('security.turnstile_secret_key', $validated['turnstile_secret_key'], 'security', 'string', true);
        }

        Audit::log('settings.captcha.updated', [
            'old' => $old,
            'site_key' => $siteKey,
            'enabled' => $request->boolean('captcha_enabled'),
            'secret_changed' => filled($validated['turnstile_secret_key'] ?? null),
        ]);

        return back()->with('status', __('Pengaturan captcha diperbarui.'));
    }

    public function testCaptchaConnection(TurnstileService $turnstile): RedirectResponse
    {
        $connected = $turnstile->testConnection();

        return back()->with($connected ? 'status' : 'error', $connected
            ? __('Koneksi Turnstile berhasil.')
            : __('Koneksi Turnstile gagal.'));
    }

    public function updateMaintenance(Request $request): RedirectResponse
    {
        $old = (bool) Setting::get('system.maintenance_mode', false);

        Setting::set('system.maintenance_mode', $request->boolean('maintenance_mode'), 'system', 'boolean');
        Audit::log('settings.maintenance.updated', [
            'old' => ['enabled' => $old],
            'enabled' => $request->boolean('maintenance_mode'),
        ]);

        return back()->with('status', __('Mode maintenance diperbarui.'));
    }

    public function updateLockout(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'max_login_attempts' => ['required', 'integer', 'between:3,20'],
            'lockout_minutes' => ['required', 'integer', 'between:1,1440'],
            'lockout_ip_enabled' => ['nullable', 'boolean'],
        ]);

        $old = [
            'max_login_attempts' => (int) Setting::get('security.max_login_attempts', 5),
            'lockout_minutes' => (int) Setting::get('security.lockout_minutes', 15),
            'lockout_ip_enabled' => (bool) Setting::get('security.lockout_ip_enabled', false),
        ];

        Setting::set('security.max_login_attempts', $validated['max_login_attempts'], 'security', 'integer');
        Setting::set('security.lockout_minutes', $validated['lockout_minutes'], 'security', 'integer');
        Setting::set('security.lockout_ip_enabled', $request->boolean('lockout_ip_enabled'), 'security', 'boolean');

        Audit::log('settings.lockout.updated', [
            'old' => $old,
            'max_login_attempts' => $validated['max_login_attempts'],
            'lockout_minutes' => $validated['lockout_minutes'],
            'lockout_ip_enabled' => $request->boolean('lockout_ip_enabled'),
        ]);

        return back()->with('status', __('Pengaturan lockout diperbarui.'));
    }

    public function updateBranding(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'app_name' => ['required', 'string', 'max:100'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'dimensions:max_width=4096,max_height=4096', 'max:2048'],
        ]);

        $oldLogo = Setting::get('branding.logo_path');
        $oldName = Branding::name();

        Setting::set('branding.app_name', $validated['app_name'], 'branding');

        if ($request->hasFile('logo')) {
            $path = Branding::storeLogo($request->file('logo'));

            Setting::set('branding.logo_path', $path, 'branding');

            if (filled($oldLogo)) {
                Storage::disk('branding')->delete($oldLogo);
            }
        } elseif ($request->boolean('remove_logo') && filled($oldLogo)) {
            Storage::disk('branding')->delete($oldLogo);
            Setting::set('branding.logo_path', null, 'branding');
        }

        Audit::log('settings.branding.updated', [
            'old' => ['app_name' => $oldName],
            'app_name' => $validated['app_name'],
            'logo_changed' => $request->hasFile('logo') || $request->boolean('remove_logo'),
        ]);

        return back()->with('status', __('Branding berhasil diperbarui.'));
    }

    public function updateNotifications(Request $request): RedirectResponse
    {
        $request->validate([
            'global' => ['nullable', 'boolean'],
            'modules' => ['nullable', 'array'],
            'modules.*' => ['boolean'],
        ]);

        $old = [
            'global' => (bool) (NotificationSetting::query()->whereNull('module')->value('email_enabled') ?? true),
            'modules' => NotificationSetting::query()->whereNotNull('module')->pluck('email_enabled', 'module')->map(fn ($enabled): bool => (bool) $enabled)->all(),
        ];

        NotificationSetting::query()->updateOrCreate(
            ['module' => null],
            ['email_enabled' => $request->boolean('global')],
        );

        $states = [];

        foreach (array_keys(config('notifications.modules', [])) as $module) {
            $enabled = $request->boolean("modules.{$module}");
            $states[$module] = $enabled;

            NotificationSetting::query()->updateOrCreate(
                ['module' => $module],
                ['email_enabled' => $enabled],
            );
        }

        Audit::log('settings.notifications.updated', [
            'old' => $old,
            'global' => $request->boolean('global'),
            'modules' => $states,
        ]);

        return back()->with('status', __('Pengaturan notifikasi berhasil diperbarui.'));
    }
}
