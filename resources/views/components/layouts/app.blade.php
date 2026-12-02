@props([
    'title' => 'Beranda',
])

@php
    $user = auth()->user();
    $can = fn (string $permission): bool => $user?->can($permission) ?? false;
    $brandName = \App\Support\Branding::name();
    $brandLogo = \App\Support\Branding::logoUrl();
    $menuGroups = $menuGroups ?? collect();
    $dropdownGroups = config('navigation.dropdown_groups', []);
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title }} &middot; {{ $brandName }}</title>

    @include('partials.theme-script')
    @include('partials.pwa-head')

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
                @if ($brandLogo)
                    <img src="{{ $brandLogo }}" alt="Logo {{ $brandName }}"
                        class="size-9 shrink-0 rounded-lg border border-border object-cover">
                @else
                    <div class="grid size-9 shrink-0 place-items-center rounded-lg bg-primary text-primary-foreground">
                        <x-heroicon-o-cube class="size-5" />
                    </div>
                @endif

                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold">{{ $brandName }}</p>
                    <p class="truncate text-xs text-muted-foreground">Templat admin</p>
                </div>

                <button type="button" @click="sidebarOpen = false" class="btn btn-ghost btn-sm ml-auto lg:hidden"
                    aria-label="Tutup menu">
                    <x-heroicon-o-x-mark class="size-4" />
                </button>
            </div>

            <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4" aria-label="Menu utama">
                @foreach ($menuGroups as $group => $menus)
                    @if (isset($dropdownGroups[$group]))
                        @php($groupActive = $menus->contains(fn ($menu): bool => $menu->isActive()))

                        <div data-nav-group="{{ $group }}" data-open="{{ $groupActive ? 'true' : 'false' }}"
                            x-data="{ open: {{ $groupActive ? 'true' : 'false' }} }">
                            <button type="button" @click="open = ! open" :aria-expanded="open"
                                class="nav-link w-full justify-between {{ $groupActive ? 'text-foreground' : '' }}">
                                <span class="flex items-center gap-3">
                                    <x-dynamic-component :component="$dropdownGroups[$group]" class="size-5" />
                                    {{ $group }}
                                </span>
                                <x-heroicon-o-chevron-down class="size-4 transition-transform" ::class="open ? 'rotate-180' : ''" />
                            </button>

                            <div x-show="open" x-cloak class="mt-1 ml-5 space-y-1 border-l border-border pl-3">
                                @foreach ($menus as $menu)
                                    <a href="{{ route($menu->route) }}" data-menu-slug="{{ $menu->slug }}"
                                        class="nav-link {{ $menu->isActive() ? 'nav-link-active' : '' }}">
                                        <x-dynamic-component :component="$menu->icon" class="size-4" />
                                        {{ $menu->label }}
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @else
                        @foreach ($menus as $menu)
                            <a href="{{ route($menu->route) }}" data-menu-slug="{{ $menu->slug }}"
                                class="nav-link {{ $menu->isActive() ? 'nav-link-active' : '' }}">
                                <x-dynamic-component :component="$menu->icon" class="size-5" />
                                {{ $menu->label }}
                            </a>
                        @endforeach
                    @endif
                @endforeach
            </nav>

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
                        <div class="relative" x-data="{ open: false }" @click.outside="open = false"
                            @keydown.escape.window="open = false">
                            <button type="button" @click="open = ! open" :aria-expanded="open" aria-haspopup="menu"
                                class="flex items-center gap-2 rounded-lg px-2 py-1 transition-colors hover:bg-muted">
                                <span class="grid size-8 place-items-center rounded-full bg-muted text-xs font-semibold">
                                    {{ strtoupper(mb_substr($user->name, 0, 1)) }}
                                </span>
                                <span class="hidden text-left sm:block">
                                    <span class="block text-xs font-medium">{{ $user->name }}</span>
                                    <span class="block text-[11px] text-muted-foreground">{{ $user->role?->name ?? 'Tanpa role' }}</span>
                                </span>
                                <x-heroicon-o-chevron-down class="hidden size-4 text-muted-foreground sm:block" />
                            </button>

                            <div x-show="open" x-cloak role="menu"
                                class="absolute right-0 z-30 mt-2 w-56 rounded-lg border border-border bg-surface p-1 shadow-lg">
                                <a href="{{ route('account.security') }}" role="menuitem"
                                    class="nav-link {{ request()->routeIs('account.security', 'password.change*') ? 'nav-link-active' : '' }}">
                                    <x-heroicon-o-user-circle class="size-5" />
                                    Keamanan akun
                                </a>

                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" role="menuitem" class="nav-link w-full">
                                        <x-heroicon-o-arrow-right-on-rectangle class="size-5" />
                                        Keluar
                                    </button>
                                </form>
                            </div>
                        </div>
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
                    <p>&copy; {{ date('Y') }} {{ $brandName }}. Templat yang dapat dipakai ulang.</p>
                    <p>Laravel {{ app()->version() }}</p>
                </div>
            </footer>
        </div>
    </div>
</body>
</html>
