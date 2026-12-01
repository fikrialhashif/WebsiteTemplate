<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

final class Audit
{
    /**
     * @param  array<string, mixed>  $properties
     */
    public static function log(string $event, array $properties = [], ?Model $causer = null, ?Request $request = null): void
    {
        $request ??= request();

        $logger = activity()
            ->withProperties($properties)
            ->tap(fn ($activity) => $activity->forceFill(self::context($request)));

        if ($causer) {
            $logger->causedBy($causer);
        }

        $logger->log($event);
    }

    /**
     * @return array<string, mixed>
     */
    public static function context(?Request $request = null): array
    {
        $request ??= request();

        return [
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'url' => $request->fullUrl(),
            'method' => $request->method(),
            'route' => $request->route()?->getName(),
            'session_id' => $request->hasSession() ? hash('sha256', $request->session()->getId()) : null,
        ];
    }
}
