<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;
use PragmaRX\Google2FAQRCode\Google2FA as QrCodeGenerator;

class TwoFactorService
{
    public function required(User $user): bool
    {
        $roles = Setting::get('security.two_factor_required_roles', []);

        return in_array($user->role?->slug, $roles, true);
    }

    public function begin(User $user): array
    {
        $secret = $user->two_factor_secret
            ? decrypt($user->two_factor_secret)
            : app(Google2FA::class)->generateSecretKey();
        $issuer = config('app.name');
        $inline = (new QrCodeGenerator)->getQRCodeInline($issuer, $user->email, $secret);
        $codes = $user->two_factor_recovery_codes
            ? []
            : collect(range(1, 8))->map(fn (): string => Str::random(10))->all();

        $user->forceFill([
            'two_factor_secret' => encrypt($secret),
            'two_factor_recovery_codes' => $user->two_factor_recovery_codes
                ?? array_map(fn (string $code): string => Hash::make($code), $codes),
            'two_factor_challenge_expires_at' => now()->addMinutes(10),
        ])->saveQuietly();

        return compact('inline', 'codes');
    }

    public function verify(User $user, string $code): bool
    {
        if (! $user->two_factor_challenge_expires_at || $user->two_factor_challenge_expires_at->isPast()) {
            return false;
        }

        $key = '2fa:attempts:'.$user->id;
        if (Cache::get($key, 0) >= 5) {
            return false;
        }
        Cache::increment($key);
        Cache::put($key, Cache::get($key), now()->addMinute());

        if ($user->two_factor_last_code === $code) {
            return false;
        }

        $secret = decrypt($user->two_factor_secret);
        $valid = strlen($code) === 6 && app(Google2FA::class)->verifyKey($secret, $code);

        if (! $valid) {
            $valid = collect($user->two_factor_recovery_codes ?? [])->contains(
                fn (string $hash): bool => Hash::check($code, $hash),
            );
        }

        if ($valid) {
            Cache::forget($key);
            $user->forceFill([
                'two_factor_confirmed_at' => now(),
                'two_factor_failed_attempts' => 0,
                'two_factor_last_code' => $code,
            ])->saveQuietly();
        } else {
            $user->increment('two_factor_failed_attempts');
        }

        return $valid;
    }
}
