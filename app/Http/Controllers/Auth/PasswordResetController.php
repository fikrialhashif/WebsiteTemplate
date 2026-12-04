<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;
use Throwable;

class PasswordResetController extends Controller
{
    public function request(): View
    {
        return view('auth.forgot-password');
    }

    public function email(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'string', 'email'],
        ]);

        $email = (string) $request->input('email');

        // Email dikirim setelah respons terkirim: SMTP yang lambat tidak membuat pengunjung menunggu,
        // dan waktu respons sama untuk email terdaftar maupun tidak (tidak membocorkan keberadaan akun).
        app()->terminating(fn () => $this->sendResetLink($request, $email));

        return back()->with('status', __('Jika email terdaftar, tautan atur ulang telah dikirim.'));
    }

    private function sendResetLink(Request $request, string $email): void
    {
        $user = User::query()->where('email', $email)->first();

        try {
            $status = Password::sendResetLink(['email' => $email]);
        } catch (Throwable $exception) {
            report($exception);
            Audit::log('password.reset_link_failed', ['email' => $email, 'reason' => 'Gagal mengirim email'], $user, $request);

            return;
        }

        if ($status === Password::RESET_LINK_SENT) {
            Audit::log('password.reset_link_sent', ['email' => $email], $user, $request);

            return;
        }

        $reason = $status === Password::RESET_THROTTLED ? 'Terlalu sering meminta tautan' : 'Email tidak terdaftar';
        Audit::log('password.reset_link_failed', ['email' => $email, 'reason' => $reason], $user, $request);
    }

    public function reset(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string', PasswordRule::defaults(), 'confirmed'],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) use ($request): void {
                $user->forceFill([
                    'password' => $password,
                    'must_change_password' => false,
                ])->save();

                $user->revokeOtherSessions();

                Audit::log('password.reset', [], $user, $request);
            },
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')->with('status', __('Kata sandi berhasil diubah. Silakan masuk.'));
        }

        return back()->withErrors(['email' => __($status)]);
    }
}
