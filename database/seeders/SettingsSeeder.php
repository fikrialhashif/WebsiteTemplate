<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            'branding.app_name' => [config('app.name'), 'string', 'branding'],
            'theme.primary' => ['#0f766e', 'string', 'theme'],
            'theme.secondary' => ['#d97706', 'string', 'theme'],
            'theme.radius' => ['0.75rem', 'string', 'theme'],
            'theme.mode' => ['system', 'string', 'theme'],
            'security.max_login_attempts' => [5, 'integer', 'security'],
            'security.lockout_minutes' => [15, 'integer', 'security'],
            'security.captcha_enabled' => [false, 'boolean', 'security'],
            'security.turnstile_site_key' => ['', 'string', 'security'],
            'security.turnstile_secret_key' => ['', 'string', 'security', true],
            'security.lockout_ip_enabled' => [false, 'boolean', 'security'],
            'system.maintenance_mode' => [false, 'boolean', 'system'],
        ];

        foreach ($defaults as $key => $definition) {
            [$value, $type, $group] = $definition;
            $secret = $definition[3] ?? false;

            if (! Setting::query()->where('key', $key)->exists()) {
                Setting::set($key, $value, $group, $type, $secret);
            }
        }
    }
}
