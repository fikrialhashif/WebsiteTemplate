@props([
    'title' => null,
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>

    @include('partials.theme-script')

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-background text-foreground">
    <div class="relative flex min-h-screen flex-col items-center justify-center px-4 py-12">
        <div class="absolute top-4 right-4">
            @include('partials.theme-toggle')
        </div>

        <div class="mb-8 flex items-center gap-3">
            <div class="grid size-10 place-items-center rounded-xl bg-primary text-primary-foreground shadow-sm">
                <x-heroicon-o-cube class="size-6" />
            </div>

            <div>
                <p class="text-lg font-semibold">{{ config('app.name') }}</p>
                <p class="text-xs text-muted-foreground">Template website reusable</p>
            </div>
        </div>

        <div class="w-full max-w-md">
            {{ $slot }}
        </div>

        <p class="mt-8 text-xs text-muted-foreground">
            &copy; {{ date('Y') }} {{ config('app.name') }}
        </p>
    </div>
</body>
</html>
