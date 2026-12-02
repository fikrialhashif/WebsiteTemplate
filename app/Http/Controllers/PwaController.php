<?php

namespace App\Http\Controllers;

use App\Support\Branding;
use App\Support\Theme;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

class PwaController extends Controller
{
    public function manifest(): JsonResponse
    {
        $name = Branding::name();
        $theme = Theme::settings();
        $dark = $theme['mode'] === 'dark';

        return response()->json([
            'name' => $name,
            'short_name' => Str::limit($name, 12, ''),
            'description' => __('Aplikasi admin :name', ['name' => $name]),
            'lang' => 'id',
            'dir' => 'ltr',
            'start_url' => '/dashboard',
            'scope' => '/',
            'display' => 'standalone',
            'orientation' => 'portrait-primary',
            'theme_color' => $theme['primary'],
            'background_color' => $dark ? '#0b1018' : '#ffffff',
            'icons' => [
                ['src' => '/pwa/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => '/pwa/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => '/pwa/icon-maskable-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
        ], 200, ['Content-Type' => 'application/manifest+json']);
    }
}
