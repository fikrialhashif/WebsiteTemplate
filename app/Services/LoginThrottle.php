<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

class LoginThrottle
{
    public function maxAttempts(): int
    {
        return max(1, (int) Setting::get('security.max_login_attempts', 5));
    }

    public function lockoutMinutes(): int
    {
        return max(1, (int) Setting::get('security.lockout_minutes', 15));
    }

    public function locked(User $user): bool
    {
        return $user->locked_until !== null && $user->locked_until->isFuture();
    }

    public function ipLocked(?string $ip): bool
    {
        if (! $this->ipEnabled() || blank($ip)) {
            return false;
        }

        return Cache::has($this->ipKey($ip).':lock');
    }

    public function recordIpFailure(?string $ip): void
    {
        if (! $this->ipEnabled() || blank($ip)) {
            return;
        }

        $key = $this->ipKey($ip).':attempts';
        $attempts = (int) Cache::get($key, 0) + 1;

        Cache::put($key, $attempts, now()->addMinutes($this->lockoutMinutes()));

        if ($attempts >= $this->maxAttempts()) {
            Cache::put($this->ipKey($ip).':lock', true, now()->addMinutes($this->lockoutMinutes()));
            Cache::forget($key);
        }
    }

    public function resetIp(?string $ip): void
    {
        if (blank($ip)) {
            return;
        }

        Cache::forget($this->ipKey($ip).':attempts');
        Cache::forget($this->ipKey($ip).':lock');
    }

    public function recordFailure(User $user): void
    {
        $user->forceFill([
            'failed_login_attempts' => $user->failed_login_attempts + 1,
        ])->saveQuietly();

        if ($user->failed_login_attempts >= $this->maxAttempts()) {
            $user->forceFill([
                'locked_until' => now()->addMinutes($this->lockoutMinutes()),
            ])->saveQuietly();
        }
    }

    public function reset(User $user): void
    {
        $user->forceFill([
            'failed_login_attempts' => 0,
            'locked_until' => null,
        ])->saveQuietly();
    }

    private function ipEnabled(): bool
    {
        return (bool) Setting::get('security.lockout_ip_enabled', false);
    }

    private function ipKey(string $ip): string
    {
        return 'login-ip:'.sha1($ip);
    }

    public function minutesRemaining(User $user): int
    {
        if ($user->locked_until === null) {
            return 0;
        }

        $seconds = $user->locked_until->getTimestamp() - now()->getTimestamp();

        return max(1, (int) ceil($seconds / 60));
    }
}
