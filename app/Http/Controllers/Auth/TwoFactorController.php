<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class TwoFactorController extends Controller
{
    public function __construct(private readonly TwoFactorService $service) {}

    public function setup(Request $request): View|RedirectResponse
    {
        $user = $request->user() ?? User::query()->find($request->session()->get('login.two_factor_user_id'));

        if (! $user) {
            return redirect()->route('login');
        }

        return view('auth.two-factor-setup', $this->service->begin($user));
    }

    public function verify(Request $request): RedirectResponse
    {
        $user = $request->user() ?? User::query()->find($request->session()->get('login.two_factor_user_id'));
        abort_unless($user, 403);
        $request->validate(['code' => ['required', 'string', 'min:6', 'max:20']]);

        if (! $this->service->verify($user, $request->string('code')->toString())) {
            return back()->withErrors(['code' => __('Kode 2FA tidak valid.')]);
        }

        Auth::login($user, (bool) $request->session()->get('login.remember'));
        $request->session()->forget(['login.two_factor_user_id', 'login.pending_user_id', 'login.remember']);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }
}
