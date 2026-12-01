<?php

namespace App\Support;

use App\Models\Setting;

final class Maintenance
{
    public static function enabled(): bool
    {
        try {
            return (bool) Setting::get('system.maintenance_mode', false);
        } catch (\Throwable) {
            return false;
        }
    }
}
