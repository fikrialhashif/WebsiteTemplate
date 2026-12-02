<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RoleSlug;
use App\Http\Controllers\Controller;
use App\Models\NotificationSetting;
use App\Models\Role;
use App\Models\Setting;
use App\Services\CaptchaService;
use App\Support\Audit;
use App\Support\Branding;
use App\Support\Theme;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(): View
    {
        return view('admin.settings.index', [
            'appName' => Branding::name(),
            'logoUrl' => Branding::logoUrl(),
            'faviconUrl' => Branding::faviconUrl(),
        ]);
    }

    public function appearance(): View
    {
        return view('admin.settings.appearance', ['theme' => Theme::settings()]);
    }

    public function notifications(): View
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

        return view('admin.settings.notifications', [
            'globalEmailEnabled' => $global === null ? true : (bool) $global,
            'notificationModules' => $modules,
        ]);
    }

    public function system(): View
    {
        return view('admin.settings.system', [
            'maintenanceMode' => (bool) Setting::get('system.maintenance_mode', false),
            // Sesi yang langsung keluar jika mode pemeliharaan diaktifkan (semua kecuali superadmin).
            'affectedSessions' => DB::table('sessions')
                ->join('users', 'users.id', '=', 'sessions.user_id')
                ->join('roles', 'roles.id', '=', 'users.role_id')
                ->where('roles.slug', '!=', RoleSlug::SuperAdmin->value)
                ->count(),
        ]);
    }

    public function security(): View
    {
        return view('admin.security.index', [
            'captchaEnabled' => (bool) Setting::get('security.captcha_enabled', false),
            'maxLoginAttempts' => (int) Setting::get('security.max_login_attempts', 5),
            'lockoutMinutes' => (int) Setting::get('security.lockout_minutes', 15),
            'lockoutIpEnabled' => (bool) Setting::get('security.lockout_ip_enabled', false),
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

        return back()->with('status', __('Peran yang wajib 2FA diperbarui.'));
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

    public function updateCaptcha(Request $request, CaptchaService $captcha): RedirectResponse
    {
        $request->validate(['captcha_enabled' => ['nullable', 'boolean']]);

        $enabled = $request->boolean('captcha_enabled');

        if ($enabled && ! $captcha->available()) {
            return back()->withErrors(['captcha' => __('Captcha tidak dapat diaktifkan: ekstensi GD tidak tersedia di server.')]);
        }

        $old = (bool) Setting::get('security.captcha_enabled', false);

        Setting::set('security.captcha_enabled', $enabled, 'security', 'boolean');

        Audit::log('settings.captcha.updated', [
            'old' => ['enabled' => $old],
            'enabled' => $enabled,
        ]);

        return back()->with('status', __('Pengaturan captcha diperbarui.'));
    }

    public function updateMaintenance(Request $request): RedirectResponse
    {
        $old = (bool) Setting::get('system.maintenance_mode', false);

        Setting::set('system.maintenance_mode', $request->boolean('maintenance_mode'), 'system', 'boolean');
        Audit::log('settings.maintenance.updated', [
            'old' => ['enabled' => $old],
            'enabled' => $request->boolean('maintenance_mode'),
        ]);

        return back()->with('status', __('Mode pemeliharaan diperbarui.'));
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

        return back()->with('status', __('Pengaturan penguncian akun diperbarui.'));
    }

    public function updateBranding(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'app_name' => ['required', 'string', 'max:100'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'dimensions:max_width=4096,max_height=4096', 'max:2048'],
            'favicon' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'dimensions:max_width=2048,max_height=2048', 'max:512'],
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

        $oldFavicon = Setting::get('branding.favicon_path');

        if ($request->hasFile('favicon')) {
            Setting::set('branding.favicon_path', Branding::storeFavicon($request->file('favicon')), 'branding');
        } elseif ($request->boolean('remove_favicon') && filled($oldFavicon)) {
            Setting::set('branding.favicon_path', null, 'branding');
        }

        if (filled($oldFavicon) && Setting::get('branding.favicon_path') !== $oldFavicon) {
            Storage::disk('branding')->delete($oldFavicon);
        }

        Audit::log('settings.branding.updated', [
            'old' => ['app_name' => $oldName],
            'app_name' => $validated['app_name'],
            'logo_changed' => $request->hasFile('logo') || $request->boolean('remove_logo'),
            'favicon_changed' => $request->hasFile('favicon') || $request->boolean('remove_favicon'),
        ]);

        return back()->with('status', __('Identitas sistem berhasil diperbarui.'));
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
