<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\LoginThrottle;
use App\Services\NewDeviceAlert;
use App\Services\TwoFactorService;
use App\Support\Audit;
use App\Support\Maintenance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class TwoFactorController extends Controller
{
    public function __construct(
        private readonly TwoFactorService $service,
        private readonly LoginThrottle $throttle,
    ) {}

    public function setup(Request $request): View|RedirectResponse
    {
        $user = $this->pendingUser($request);

        if (! $user) {
            return redirect()->route('login');
        }

        if ($user->two_factor_confirmed_at) {
            return redirect()->route('two-factor.challenge');
        }

        return view('auth.two-factor-setup', $this->service->begin($user));
    }

    public function challenge(Request $request): View|RedirectResponse
    {
        $user = $this->pendingUser($request);

        if (! $user) {
            return redirect()->route('login');
        }

        if (! $user->two_factor_confirmed_at) {
            return redirect()->route('two-factor.setup');
        }

        return view('auth.two-factor-challenge');
    }

    public function enable(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->two_factor_confirmed_at) {
            return back()->with('status', __('2FA sudah aktif.'));
        }

        // Password diminta agar sesi yang dibajak tidak bisa memasang perangkat 2FA milik penyerang.
        $request->validate(['password' => ['required', 'current_password']]);

        $this->service->startChallenge($request, $user);

        return redirect()->route('two-factor.setup');
    }

    public function disable(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->two_factor_confirmed_at, 403);

        $request->validate(['password' => ['required', 'current_password']]);

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_challenge_expires_at' => null,
            'two_factor_failed_attempts' => 0,
            'two_factor_last_code' => null,
            'two_factor_last_used_at' => null,
        ])->saveQuietly();

        Audit::log('2fa.disabled', ['email' => $user->email], $user, $request);

        if ($this->service->required($user)) {
            $this->service->startChallenge($request, $user);

            return redirect()->route('two-factor.setup');
        }

        return back()->with('status', __('2FA dinonaktifkan.'));
    }

    public function verify(Request $request): RedirectResponse
    {
        $user = $this->pendingUser($request);

        if (! $user) {
            return redirect()->route('login');
        }

        $request->validate(['code' => ['required', 'string', 'min:6', 'max:20']]);

        if ($this->throttle->locked($user)) {
            $this->forgetPending($request);

            return redirect()->route('login')->withErrors([
                'email' => __('Akun terkunci sementara. Coba lagi dalam :minutes menit.', [
                    'minutes' => $this->throttle->minutesRemaining($user),
                ]),
            ]);
        }

        if (! $this->service->verify($user, $request->string('code')->toString())) {
            if ($this->throttle->locked($user)) {
                $this->forgetPending($request);

                return redirect()->route('login')->withErrors([
                    'email' => __('Akun terkunci sementara. Coba lagi dalam :minutes menit.', [
                        'minutes' => $this->throttle->minutesRemaining($user),
                    ]),
                ]);
            }

            return back()->withErrors(['code' => __('Kode 2FA tidak valid.')]);
        }

        if (Maintenance::enabled() && ! $user->isSuperAdmin()) {
            $this->forgetPending($request);

            return redirect()->route('login')->withErrors([
                'email' => __('Sistem sedang dalam pemeliharaan. Hanya superadmin yang dapat masuk.'),
            ]);
        }

        // Pengguna yang sudah login hanya mengaktifkan 2FA; ini bukan login baru.
        if (Auth::id() === $user->id) {
            $this->forgetPending($request);

            return redirect()->route('account.security')->with('status', __('2FA berhasil diaktifkan.'));
        }

        $remember = (bool) $request->session()->get('login.remember', false);
        $request->session()->forget(['login.two_factor_user_id', 'login.two_factor_expires_at', 'login.remember']);
        $request->session()->regenerate();
        Auth::login($user, $remember);

        $this->throttle->resetIp($request->ip());

        $user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
            'failed_login_attempts' => 0,
            'locked_until' => null,
        ])->saveQuietly();

        app(NewDeviceAlert::class)->check($request, $user);

        Audit::log('login.success', ['email' => $user->email], $user, $request);

        if ($user->must_change_password) {
            return redirect()->route('password.change');
        }

        return redirect()->intended(route('dashboard'));
    }

    private function pendingUser(Request $request): ?User
    {
        $userId = $request->session()->get('login.two_factor_user_id');
        $expiresAt = $request->session()->get('login.two_factor_expires_at');

        if (! $userId || ! $expiresAt || now()->getTimestamp() > (int) $expiresAt) {
            $this->forgetPending($request);

            return null;
        }

        $user = User::query()->find($userId);

        if (! $user || ! $user->is_active) {
            $this->forgetPending($request);

            return null;
        }

        return $user;
    }

    private function forgetPending(Request $request): void
    {
        $request->session()->forget([
            'login.two_factor_user_id',
            'login.two_factor_expires_at',
            'login.remember',
        ]);
    }
}
