<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\CaptchaService;
use App\Services\LoginThrottle;
use App\Services\TwoFactorService;
use App\Support\Audit;
use App\Support\Maintenance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    private const DUMMY_HASH = '$2y$12$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';

    public function __construct(
        private readonly LoginThrottle $throttle,
        private readonly CaptchaService $captcha,
        private readonly TwoFactorService $twoFactor,
    ) {}

    public function show(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        if ($this->throttle->ipLocked($request->ip())) {
            throw ValidationException::withMessages([
                'email' => __('Terlalu banyak percobaan login. Coba lagi dalam :minutes menit.', [
                    'minutes' => $this->throttle->lockoutMinutes(),
                ]),
            ]);
        }

        $user = User::query()->where('email', $credentials['email'])->first();

        if (! $user) {
            // Hash palsu menyamakan waktu respons dengan email yang terdaftar.
            Hash::check($credentials['password'], self::DUMMY_HASH);
            $this->throttle->recordIpFailure($request->ip());
            $this->logFailed($credentials['email'], $request);

            throw ValidationException::withMessages([
                'email' => __('Email atau password salah.'),
            ]);
        }

        $passwordValid = Hash::check($credentials['password'], $user->password);

        if ($this->throttle->locked($user)) {
            // Status terkunci hanya dibuka untuk yang memegang password benar, agar email tidak bisa ditebak.
            throw ValidationException::withMessages([
                'email' => $passwordValid
                    ? __('Akun terkunci sementara. Coba lagi dalam :minutes menit.', [
                        'minutes' => $this->throttle->minutesRemaining($user),
                    ])
                    : __('Email atau password salah.'),
            ]);
        }

        if (! $user->is_active || ! $passwordValid) {
            $this->throttle->recordFailure($user);
            $this->throttle->recordIpFailure($request->ip());
            $this->logFailed($user->email, $request, $user);

            throw ValidationException::withMessages([
                'email' => __('Email atau password salah.'),
            ]);
        }

        $request->session()->put('login.pending_user_id', $user->id);
        $request->session()->put('login.remember', $request->boolean('remember'));

        if ($this->captcha->enabled()) {
            return redirect()->route('login.captcha');
        }

        return $this->continueAfterCaptcha($request, $user);
    }

    public function showCaptcha(Request $request): View|RedirectResponse
    {
        $user = $this->pendingUser($request);

        if (! $user) {
            return redirect()->route('login');
        }

        if (! $this->captcha->enabled()) {
            return $this->continueAfterCaptcha($request, $user);
        }

        return view('auth.captcha');
    }

    public function captchaImage(Request $request): Response|RedirectResponse
    {
        if (! $this->pendingUser($request) || ! $this->captcha->enabled()) {
            return redirect()->route('login');
        }

        return response($this->captcha->issue($request), 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, private',
            'Pragma' => 'no-cache',
        ]);
    }

    public function verifyCaptcha(Request $request): RedirectResponse
    {
        $user = $this->pendingUser($request);

        if (! $user) {
            return redirect()->route('login');
        }

        $request->validate([
            'captcha' => ['required', 'string', 'max:10'],
        ]);

        if (! $this->captcha->verify($request, $request->string('captcha')->toString())) {
            Audit::log('login.captcha_failed', [
                'email' => $user->email,
            ], $user, $request);

            throw ValidationException::withMessages([
                'captcha' => __('Kode captcha salah atau kedaluwarsa. Coba lagi dengan gambar baru.'),
            ]);
        }

        return $this->continueAfterCaptcha($request, $user);
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user) {
            Audit::log('logout', [
                'email' => $user->email,
            ], $user, $request);
        }

        Auth::logout();

        $request->session()->forget([
            'login.two_factor_user_id',
            'login.two_factor_expires_at',
            'login.pending_user_id',
            'login.remember',
        ]);

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function continueAfterCaptcha(Request $request, User $user): RedirectResponse
    {
        if (Maintenance::enabled() && ! $user->isSuperAdmin()) {
            $request->session()->forget(['login.pending_user_id', 'login.remember']);

            throw ValidationException::withMessages([
                'email' => __('Sistem sedang maintenance. Hanya superadmin yang dapat masuk.'),
            ]);
        }

        if ($user->two_factor_confirmed_at) {
            return $this->startTwoFactor($request, $user, 'two-factor.challenge');
        }

        if ($this->twoFactor->required($user)) {
            return $this->startTwoFactor($request, $user, 'two-factor.setup');
        }

        return $this->completeLogin($request, $user);
    }

    private function startTwoFactor(Request $request, User $user, string $route): RedirectResponse
    {
        $user->forceFill(['two_factor_challenge_expires_at' => now()->addMinutes(5)])->saveQuietly();

        $request->session()->put('login.two_factor_user_id', $user->id);
        $request->session()->put('login.two_factor_expires_at', now()->addMinutes(5)->getTimestamp());

        return redirect()->route($route);
    }

    private function completeLogin(Request $request, User $user): RedirectResponse
    {
        $remember = (bool) $request->session()->pull('login.remember', false);
        $request->session()->forget('login.pending_user_id');

        Auth::login($user, $remember);

        $this->throttle->resetIp($request->ip());

        $request->session()->regenerate();

        $user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
            'failed_login_attempts' => 0,
            'locked_until' => null,
        ])->saveQuietly();

        Audit::log('login.success', [
            'email' => $user->email,
        ], $user, $request);

        if ($user->must_change_password) {
            return redirect()->route('password.change');
        }

        return redirect()->intended(route('dashboard'));
    }

    private function pendingUser(Request $request): ?User
    {
        $userId = $request->session()->get('login.pending_user_id');

        if (! $userId) {
            return null;
        }

        $user = User::query()->find($userId);

        if (! $user || ! $user->is_active || $this->throttle->locked($user)) {
            $request->session()->forget('login.pending_user_id');

            return null;
        }

        return $user;
    }

    private function logFailed(string $email, Request $request, ?User $user = null): void
    {
        Audit::log('login.failed', [
            'email' => $email,
        ], $user, $request);
    }
}
