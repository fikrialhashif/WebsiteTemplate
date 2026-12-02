@php
    // Halaman error harus tetap tampil walau database tidak terjangkau.
    try {
        $brandName = \App\Support\Branding::name();
        $themed = true;
        \App\Support\Theme::settings();
    } catch (\Throwable) {
        $brandName = config('app.name');
        $themed = false;
    }
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · {{ $brandName }}</title>

    @if ($themed)
        @include('partials.theme-script')
    @else
        <script>
            document.documentElement.classList.toggle('dark', window.matchMedia('(prefers-color-scheme: dark)').matches);
        </script>
    @endif

    @include('partials.pwa-head')

    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-background text-foreground">
    <main class="flex min-h-screen flex-col items-center justify-center px-4 py-12 text-center">
        <p class="text-sm font-medium text-muted-foreground">{{ $brandName }}</p>
        <p class="mt-6 text-6xl font-semibold tracking-tight text-primary">@yield('code')</p>
        <h1 class="mt-4 text-xl font-semibold tracking-tight">@yield('title')</h1>
        <p class="mt-2 max-w-md text-sm text-muted-foreground">@yield('message')</p>

        <div class="mt-8 flex flex-wrap justify-center gap-2">
            @yield('actions')
        </div>
    </main>
</body>
</html>
