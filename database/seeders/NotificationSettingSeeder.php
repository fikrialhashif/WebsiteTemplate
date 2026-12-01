<?php

namespace Database\Seeders;

use App\Models\NotificationSetting;
use Illuminate\Database\Seeder;

class NotificationSettingSeeder extends Seeder
{
    public function run(): void
    {
        NotificationSetting::query()->firstOrCreate(
            ['module' => null],
            ['email_enabled' => true],
        );

        foreach (array_keys(config('notifications.modules', [])) as $module) {
            NotificationSetting::query()->firstOrCreate(
                ['module' => $module],
                ['email_enabled' => true],
            );
        }
    }
}
