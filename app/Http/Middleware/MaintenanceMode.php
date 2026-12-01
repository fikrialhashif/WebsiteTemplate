<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class MaintenanceMode
{
    public function handle(Request $request, Closure $next): Response
    {
        try {
            $enabled = (bool) Setting::get('system.maintenance_mode', false);
        } catch (\Throwable) {
            return $next($request);
        }

        if (! $enabled || $request->is('login*', 'logout', 'two-factor*') || $request->is('build/*', 'branding/*') || (app()->runningInConsole() && ! app()->runningUnitTests())) {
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
