<?php

namespace App\Support;

use App\Models\NotificationSetting;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as NotificationFacade;

final class NotificationGate
{
    public static function send(mixed $notifiable, Notification $notification, string $module): bool
    {
        if (! array_key_exists($module, config('notifications.modules', []))) {
            throw new \InvalidArgumentException('Modul notifikasi tidak terdaftar.');
        }

        if (! NotificationSetting::effectiveEmailEnabled($module)) {
            return false;
        }

        NotificationFacade::send($notifiable, $notification);

        return true;
    }
}
