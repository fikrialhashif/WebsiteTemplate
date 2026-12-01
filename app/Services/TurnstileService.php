<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;

class TurnstileService
{
    public function enabled(): bool
    {
        return (bool) Setting::get('security.captcha_enabled', false);
    }

    public function siteKey(): ?string
    {
        $siteKey = Setting::get('security.turnstile_site_key');

        return filled($siteKey) ? (string) $siteKey : null;
    }

    public function testConnection(): bool
    {
        $secret = Setting::get('security.turnstile_secret_key');

        if (blank($secret)) {
            return false;
        }

        return Http::timeout(10)->get('https://challenges.cloudflare.com/turnstile/v0/siteverify')->successful();
    }

    public function verify(?string $token, ?string $ip = null): bool
    {
        if (blank($token)) {
            return false;
        }

        $secret = Setting::get('security.turnstile_secret_key');

        if (blank($secret)) {
            return false;
        }

        $response = Http::asForm()
            ->timeout(10)
            ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                'secret' => $secret,
                'response' => $token,
                'remoteip' => $ip,
            ]);

        return $response->successful() && (bool) $response->json('success');
    }
}
