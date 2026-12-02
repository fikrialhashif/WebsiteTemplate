<?php

namespace App\Http\Middleware;

use App\Services\TwoFactorService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordChanged
{
    public function __construct(private readonly TwoFactorService $twoFactor) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user?->must_change_password && ! $request->routeIs('password.change', 'password.change.update', 'logout')) {
            return redirect()->route('password.change');
        }

        if ($user && $this->twoFactor->required($user) && ! $user->two_factor_confirmed_at && ! $request->routeIs('two-factor.setup', 'two-factor.verify', 'logout')) {
            $this->twoFactor->startChallenge($request, $user);

            return redirect()->route('two-factor.setup');
        }

        return $next($request);
    }
}
