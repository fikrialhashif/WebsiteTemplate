<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;
use PragmaRX\Google2FAQRCode\Google2FA as QrCodeGenerator;

class TwoFactorService
{
    public function __construct(private readonly LoginThrottle $throttle) {}

    public function required(User $user): bool
    {
        $roles = Setting::get('security.two_factor_required_roles', []);

        return in_array($user->role?->slug, $roles, true);
    }

    /**
     * Membuka sesi tantangan 2FA (5 menit) untuk setup/verifikasi, termasuk bagi pengguna yang sudah login.
     */
    public function startChallenge(Request $request, User $user): void
    {
        $user->forceFill(['two_factor_challenge_expires_at' => now()->addMinutes(5)])->saveQuietly();

        $request->session()->put('login.two_factor_user_id', $user->id);
        $request->session()->put('login.two_factor_expires_at', now()->addMinutes(5)->getTimestamp());
    }

    public function begin(User $user): array
    {
        $secret = $user->two_factor_secret
            ? decrypt($user->two_factor_secret)
            : app(Google2FA::class)->generateSecretKey();
        $issuer = config('app.name');
        $inline = (new QrCodeGenerator)->getQRCodeInline($issuer, $user->email, $secret);
        // Sebelum dikonfirmasi, kode dibuat ulang tiap setup dibuka agar pengguna selalu melihat kode yang berlaku.
        $codes = $user->two_factor_confirmed_at
            ? []
            : collect(range(1, 8))->map(fn (): string => Str::random(10))->all();

        $user->forceFill([
            'two_factor_secret' => encrypt($secret),
            'two_factor_recovery_codes' => $user->two_factor_confirmed_at
                ? $user->two_factor_recovery_codes
                : array_map(fn (string $code): string => hash('sha256', $code), $codes),
            'two_factor_challenge_expires_at' => now()->addMinutes(5),
        ])->saveQuietly();

        return compact('inline', 'codes');
    }

    public function verify(User $user, string $code): bool
    {
        if (! $user->two_factor_secret || ! $user->two_factor_challenge_expires_at || $user->two_factor_challenge_expires_at->isPast()) {
            return false;
        }

        if ($this->throttle->locked($user)) {
            return false;
        }

        $key = '2fa:attempts:'.$user->id;
        Cache::add($key, 0, now()->addMinute());

        if (Cache::increment($key) > 5) {
            return false;
        }

        $secret = decrypt($user->two_factor_secret);
        $verifiedSlice = false;
        $google = app(Google2FA::class);
        $interval = $google->getKeyRegeneration();

        if (strlen($code) === 6) {
            // Pustaka membandingkan "jendela waktu" (detik / interval), bukan detik; 0 = belum pernah dipakai.
            $lastSlice = $user->two_factor_last_used_at ? intdiv($user->two_factor_last_used_at->getTimestamp(), $interval) : 0;
            // Waktu diambil dari now() (bukan time()) agar konsisten dengan jam aplikasi dan bisa diuji.
            $verifiedSlice = $google->verifyKeyNewer($secret, $code, $lastSlice, 1, intdiv(now()->getTimestamp(), $interval));
        }

        $valid = is_int($verifiedSlice);
        $recoveryIndex = null;

        if (! $valid) {
            foreach ($user->two_factor_recovery_codes ?? [] as $index => $hash) {
                if (hash_equals($hash, hash('sha256', $code))) {
                    $recoveryIndex = $index;
                    $valid = true;
                    break;
                }
            }
        }

        if ($valid) {
            Cache::forget($key);

            $codes = $user->two_factor_recovery_codes ?? [];

            if ($recoveryIndex !== null) {
                unset($codes[$recoveryIndex]);
                Audit::log('2fa.recovery_code_used', ['email' => $user->email], $user);
            }

            $firstConfirmation = $user->two_factor_confirmed_at === null;

            $user->forceFill([
                'two_factor_confirmed_at' => $user->two_factor_confirmed_at ?? now(),
                'two_factor_failed_attempts' => 0,
                'two_factor_last_used_at' => is_int($verifiedSlice)
                    ? Carbon::createFromTimestamp($verifiedSlice * $interval, config('app.timezone'))
                    : $user->two_factor_last_used_at,
                'two_factor_recovery_codes' => $recoveryIndex !== null ? array_values($codes) : $codes,
            ])->saveQuietly();

            if ($firstConfirmation) {
                Audit::log('2fa.enabled', ['email' => $user->email], $user);
            }
        } else {
            $user->increment('two_factor_failed_attempts');
            $this->throttle->recordFailure($user);
            $this->throttle->recordIpFailure(request()->ip());
        }

        return $valid;
    }
}
