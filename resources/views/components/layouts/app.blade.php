@props([
    'title' => 'Dashboard',
])

@php
    $user = auth()->user();
    $can = fn (string $permission): bool => $user?->can($permission) ?? false;
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title }} &middot; {{ config('app.name') }}</title>

    @include('partials.theme-script')

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-background text-foreground" x-data="{ sidebarOpen: false }">
    <div class="min-h-screen lg:grid lg:grid-cols-[16rem_minmax(0,1fr)]">
        <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false"
            class="fixed inset-0 z-30 bg-foreground/40 lg:hidden"></div>

        <aside
            class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col border-r border-border bg-surface transition-transform duration-200 lg:static lg:translate-x-0"
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'">
            <div class="flex h-16 items-center gap-3 border-b border-border px-5">
                <div class="grid size-9 shrink-0 place-items-center rounded-lg bg-primary text-primary-foreground">
                    <x-heroicon-o-cube class="size-5" />
                </div>

                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold">{{ config('app.name') }}</p>
                    <p class="truncate text-xs text-muted-foreground">Admin template</p>
                </div>

                <button type="button" @click="sidebarOpen = false" class="btn btn-ghost btn-sm ml-auto lg:hidden"
                    aria-label="Tutup menu">
                    <x-heroicon-o-x-mark class="size-4" />
                </button>
            </div>

            <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4">
                <p class="nav-label pt-0">Umum</p>

                <a href="{{ route('dashboard') }}"
                    class="nav-link {{ request()->routeIs('dashboard') ? 'nav-link-active' : '' }}">
                    <x-heroicon-o-home class="size-5" />
                    Dashboard
                </a>

                <a href="{{ route('styleguide') }}"
                    class="nav-link {{ request()->routeIs('styleguide') ? 'nav-link-active' : '' }}">
                    <x-heroicon-o-swatch class="size-5" />
                    Styleguide
                </a>

                @if ($can(\App\Enums\Permission::UsersView->value) || $can(\App\Enums\Permission::RolesView->value) || $can(\App\Enums\Permission::ActivityLogView->value))
                    <p class="nav-label">Administrasi</p>

                    @if ($can(\App\Enums\Permission::UsersView->value))
                        <a href="{{ route('admin.users.index') }}"
                            class="nav-link {{ request()->routeIs('admin.users.*') ? 'nav-link-active' : '' }}">
                            <x-heroicon-o-users class="size-5" />
                            Pengguna
                        </a>
                    @endif

                    @if ($can(\App\Enums\Permission::RolesView->value))
                        <a href="{{ route('admin.roles.index') }}"
                            class="nav-link {{ request()->routeIs('admin.roles.*') ? 'nav-link-active' : '' }}">
                            <x-heroicon-o-shield-check class="size-5" />
                            Role
                        </a>
                    @endif

                    @if ($can(\App\Enums\Permission::ActivityLogView->value))
                        <a href="{{ route('admin.activity-log.index') }}"
                            class="nav-link {{ request()->routeIs('admin.activity-log.*') ? 'nav-link-active' : '' }}">
                            <x-heroicon-o-document-text class="size-5" />
                            Activity log
                        </a>
                    @endif
                @endif

                @if ($user)
                    <p class="nav-label">Akun</p>

                    <a href="{{ route('password.change') }}"
                        class="nav-link {{ request()->routeIs('password.change*') ? 'nav-link-active' : '' }}">
                        <x-heroicon-o-key class="size-5" />
                        Ubah password
                    </a>
                @endif
            </nav>

            <div class="border-t border-border p-4">
                <div class="rounded-lg bg-muted/60 p-3 text-xs text-muted-foreground">
                    <p class="font-medium text-foreground">Fase 2</p>
                    <p class="mt-1">Auth, RBAC, dan master pengguna.</p>
                </div>
            </div>
        </aside>

        <div class="flex min-h-screen min-w-0 flex-col">
            <header
                class="sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-border bg-background/80 px-4 backdrop-blur sm:px-6 lg:px-8">
                <button type="button" @click="sidebarOpen = true" class="btn btn-ghost btn-sm lg:hidden"
                    aria-label="Buka menu">
                    <x-heroicon-o-bars-3 class="size-5" />
                </button>

                <h1 class="min-w-0 truncate text-sm font-semibold sm:text-base">{{ $title }}</h1>

                <div class="ml-auto flex items-center gap-2">
                    @include('partials.theme-toggle')

                    <div class="hidden h-8 w-px bg-border sm:block"></div>

                    @if ($user)
                        <div class="flex items-center gap-2">
                            <div class="grid size-8 place-items-center rounded-full bg-muted text-xs font-semibold">
                                {{ strtoupper(mb_substr($user->name, 0, 1)) }}
                            </div>
                            <div class="hidden text-left sm:block">
                                <p class="text-xs font-medium">{{ $user->name }}</p>
                                <p class="text-[11px] text-muted-foreground">{{ $user->role?->name ?? 'Tanpa role' }}</p>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="btn btn-ghost btn-sm" aria-label="Keluar">
                                <x-heroicon-o-arrow-right-on-rectangle class="size-4" />
                                <span class="hidden sm:inline">Keluar</span>
                            </button>
                        </form>
                    @else
                        <x-ui.button :href="route('login')" size="sm">Masuk</x-ui.button>
                    @endif
                </div>
            </header>

            <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8">
                @if (session('status'))
                    <x-ui.alert variant="success" class="mb-6">{{ session('status') }}</x-ui.alert>
                @endif

                {{ $slot }}
            </main>

            <footer class="border-t border-border px-4 py-4 text-xs text-muted-foreground sm:px-6 lg:px-8">
                <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                    <p>&copy; {{ date('Y') }} {{ config('app.name') }}. Template reusable.</p>
                    <p>Laravel {{ app()->version() }}</p>
                </div>
            </footer>
        </div>
    </div>
</body>
</html>
