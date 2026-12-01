<?php

namespace App\Services;

final class UserAgentService
{
    public function parse(?string $userAgent): array
    {
        $userAgent ??= '';
        $browser = str_contains($userAgent, 'Edg/') ? 'Edge' : (str_contains($userAgent, 'Chrome/') ? 'Chrome' : (str_contains($userAgent, 'Firefox/') ? 'Firefox' : 'Browser'));
        $os = str_contains($userAgent, 'Windows') ? 'Windows' : (str_contains($userAgent, 'Mac OS') ? 'macOS' : (str_contains($userAgent, 'Linux') ? 'Linux' : 'OS'));

        return compact('browser', 'os');
    }
}
