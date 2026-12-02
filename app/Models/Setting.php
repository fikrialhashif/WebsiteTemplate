<?php

namespace App\Models;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;

class Setting extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'key',
        'value',
        'group',
        'type',
        'is_secret',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_secret' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => app()->forgetInstance('settings.cache'));
        static::deleted(fn () => app()->forgetInstance('settings.cache'));
    }

    /**
     * Satu query per request; dibuang otomatis saat setting disimpan atau dihapus lewat model.
     *
     * @return Collection<string, self>
     */
    protected static function loaded(): Collection
    {
        return app()->instance('settings.cache', app()->bound('settings.cache')
            ? app('settings.cache')
            : static::query()->get()->keyBy('key'));
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $setting = static::loaded()->get($key);

        if (! $setting) {
            return $default;
        }

        $value = $setting->value;

        if ($setting->is_secret && $value !== null) {
            try {
                $value = Crypt::decryptString($value);
            } catch (DecryptException) {
                return $default;
            }
        }

        return $setting->castValue($value);
    }

    public static function set(
        string $key,
        mixed $value,
        string $group = 'general',
        string $type = 'string',
        bool $isSecret = false,
    ): self {
        $raw = match (true) {
            is_bool($value) => $value ? '1' : '0',
            is_array($value), is_object($value) => json_encode($value),
            is_null($value) => null,
            default => (string) $value,
        };

        if ($isSecret && $raw !== null) {
            $raw = Crypt::encryptString($raw);
        }

        return static::query()->updateOrCreate(
            ['key' => $key],
            [
                'value' => $raw,
                'group' => $group,
                'type' => $type,
                'is_secret' => $isSecret,
            ],
        );
    }

    protected function castValue(?string $value): mixed
    {
        return match ($this->type) {
            'boolean' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            'integer' => $value === null ? null : (int) $value,
            'float' => $value === null ? null : (float) $value,
            'json' => $value === null ? null : json_decode($value, true),
            default => $value,
        };
    }
}
