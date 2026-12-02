<?php

namespace App\Models;

use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Activitylog\Models\Activity as SpatieActivity;

class Activity extends SpatieActivity
{
    protected static function booted(): void
    {
        static::saving(function (self $activity): void {
            $activity->properties = static::redact(
                $activity->properties?->toArray() ?? [],
            );
        });

        static::updating(function (): void {
            throw new DomainException('Activity log bersifat read-only.');
        });

        static::deleting(function (): void {
            throw new DomainException('Activity log bersifat read-only.');
        });
    }

    /**
     * Query builder yang menolak update/delete massal (event model tidak terpicu di jalur ini).
     */
    public function newEloquentBuilder($query): Builder
    {
        return new class($query) extends Builder
        {
            public function update(array $values): never
            {
                throw new DomainException('Activity log bersifat read-only.');
            }

            public function delete(): never
            {
                throw new DomainException('Activity log bersifat read-only.');
            }
        };
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function redact(array $data): array
    {
        $sensitiveKeys = config('activitylog.sensitive_keys', []);
        $redacted = [];

        foreach ($data as $key => $value) {
            if (is_string($key) && static::isSensitive($key, $sensitiveKeys)) {
                $redacted[$key] = '[REDACTED]';

                continue;
            }

            if (is_array($value)) {
                $value = static::redact($value);
            }

            $redacted[$key] = $value;
        }

        return $redacted;
    }

    /**
     * @param  array<int, string>  $sensitiveKeys
     */
    protected static function isSensitive(string $key, array $sensitiveKeys): bool
    {
        $key = strtolower($key);

        foreach ($sensitiveKeys as $sensitiveKey) {
            if (str_contains($key, strtolower($sensitiveKey))) {
                return true;
            }
        }

        return false;
    }
}
