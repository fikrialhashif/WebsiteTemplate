@php
    try {
        $pwaColor = \App\Support\Theme::settings()['primary'];
        $faviconUrl = \App\Support\Branding::faviconUrl();
    } catch (\Throwable) {
        $pwaColor = '#0f766e';
        $faviconUrl = null;
    }
@endphp
<link rel="manifest" href="{{ url('/manifest.webmanifest') }}">
<meta name="theme-color" content="{{ $pwaColor }}">
<link rel="icon" type="image/png" href="{{ $faviconUrl ?? asset('pwa/icon-192.png') }}">
<link rel="apple-touch-icon" href="{{ asset('pwa/icon-192.png') }}">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
