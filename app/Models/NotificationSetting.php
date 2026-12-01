<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotificationSetting extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'module',
        'email_enabled',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_enabled' => 'boolean',
        ];
    }

    public static function effectiveEmailEnabled(?string $module = null): bool
    {
        $global = static::query()->whereNull('module')->value('email_enabled');
        $globalEnabled = $global === null ? true : (bool) $global;

        if ($module === null) {
            return $globalEnabled;
        }

        $moduleValue = static::query()->where('module', $module)->value('email_enabled');

        return $globalEnabled && ($moduleValue === null ? true : (bool) $moduleValue);
    }
}
