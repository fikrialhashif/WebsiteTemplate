<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            'security.max_login_attempts' => [5, 'integer', 'security'],
            'security.lockout_minutes' => [15, 'integer', 'security'],
            'security.captcha_enabled' => [false, 'boolean', 'security'],
            'security.lockout_ip_enabled' => [false, 'boolean', 'security'],
        ];

        foreach ($defaults as $key => [$value, $type, $group]) {
            if (! Setting::query()->where('key', $key)->exists()) {
                Setting::set($key, $value, $group, $type);
            }
        }
    }
}
