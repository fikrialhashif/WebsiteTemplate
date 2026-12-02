<?php

namespace App\Http\Middleware;

use App\Support\Maintenance;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class MaintenanceMode
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Maintenance::enabled() || $request->is('login*', 'logout', 'two-factor/setup', 'two-factor/challenge', 'two-factor/verify') || $request->is('build/*', 'branding/*', 'pwa/*', 'offline', 'manifest.webmanifest', 'sw.js') || (app()->runningInConsole() && ! app()->runningUnitTests())) {
            return $next($request);
        }

        if ($request->user()?->isSuperAdmin()) {
            return $next($request);
        }

        if (Auth::check()) {
            Auth::logout();
            $request->session()->invalidate();
        }

        return response()->view('errors.503', [], 503)->header('Retry-After', '300');
    }
}
