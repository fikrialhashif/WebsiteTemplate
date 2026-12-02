<?php

use App\Http\Middleware\EnsurePasswordChanged;
use App\Http\Middleware\EnsurePermission;
use App\Http\Middleware\EnsureUserActive;
use App\Http\Middleware\MaintenanceMode;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [EnsureUserActive::class, MaintenanceMode::class]);
        // Tamu yang membuka URL terlindungi harus melihat halaman maintenance, bukan dialihkan ke login.
        $middleware->prependToPriorityList(before: AuthenticatesRequests::class, prepend: MaintenanceMode::class);
        $middleware->redirectGuestsTo(fn (Request $request) => $request->session()->has('login.two_factor_user_id')
            ? route('two-factor.setup')
            : route('login'));
        $middleware->alias([
            'password.changed' => EnsurePasswordChanged::class,
            'permission' => EnsurePermission::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
