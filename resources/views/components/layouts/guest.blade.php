@props([
    'title' => null,
])

@php
    $brandName = \App\Support\Branding::name();
    $brandLogo = \App\Support\Branding::logoUrl();
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ? $title.' · ' : '' }}{{ $brandName }}</title>

    @include('partials.theme-script')
    @include('partials.pwa-head')

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-background text-foreground">
    <div class="min-h-screen lg:grid lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)]">
        <aside class="relative hidden flex-col justify-between overflow-hidden border-r border-border bg-muted/40 p-12 lg:flex">
            <div aria-hidden="true" class="pointer-events-none absolute inset-0 opacity-60" style="background-image: radial-gradient(var(--border) 1.2px, transparent 1.2px); background-size: 22px 22px; mask-image: linear-gradient(to bottom, transparent, black 30%, black 70%, transparent)"></div>
            <div class="flex items-center gap-3">
                @if ($brandLogo)
                    <img src="{{ $brandLogo }}" alt="Logo {{ $brandName }}" class="size-10 rounded-xl border border-border object-cover">
                @else
                    <div class="grid size-10 place-items-center rounded-xl bg-primary text-primary-foreground">
                        <x-heroicon-o-cube class="size-6" />
                    </div>
                @endif
                <p class="text-lg font-semibold">{{ $brandName }}</p>
            </div>

            <div class="relative max-w-md">
                <span class="mb-4 block h-1 w-12 rounded-full bg-secondary"></span>
                <h2 class="text-3xl font-semibold tracking-tight text-balance">Satu panel untuk mengelola pengguna, akses, dan data.</h2>
                <ul class="mt-8 space-y-4 text-sm text-muted-foreground">
                    <li class="flex gap-3"><x-heroicon-o-shield-check class="mt-0.5 size-5 shrink-0 text-primary" />Hak akses per peran, lengkap dengan verifikasi dua langkah.</li>
                    <li class="flex gap-3"><x-heroicon-o-lock-closed class="mt-0.5 size-5 shrink-0 text-secondary" />Cadangan dan berkas terenkripsi, dapat dipulihkan kapan saja.</li>
                    <li class="flex gap-3"><x-heroicon-o-document-text class="mt-0.5 size-5 shrink-0 text-primary" />Setiap perubahan penting tercatat di log aktivitas.</li>
                </ul>
            </div>

            <p class="relative text-xs text-muted-foreground">&copy; {{ date('Y') }} {{ $brandName }}</p>
        </aside>

        <div class="relative flex min-h-screen flex-col items-center justify-center px-4 py-12">
            <div class="absolute top-4 right-4">
                @include('partials.theme-toggle')
            </div>

            <div class="mb-8 flex items-center gap-3 lg:hidden">
                @if ($brandLogo)
                    <img src="{{ $brandLogo }}" alt="Logo {{ $brandName }}" class="size-10 rounded-xl border border-border object-cover shadow-sm">
                @else
                    <div class="grid size-10 place-items-center rounded-xl bg-primary text-primary-foreground shadow-sm">
                        <x-heroicon-o-cube class="size-6" />
                    </div>
                @endif
                <p class="text-lg font-semibold">{{ $brandName }}</p>
            </div>

            <div class="page-enter w-full max-w-md">
                {{ $slot }}
            </div>

            <p class="mt-8 text-xs text-muted-foreground lg:hidden">&copy; {{ date('Y') }} {{ $brandName }}</p>
        </div>
    </div>
</body>
</html>
