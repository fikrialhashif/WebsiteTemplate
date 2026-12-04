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
    $paletteItems = $menuGroups->flatten()->map(fn ($menu): array => ['label' => $menu->label, 'group' => (string) $menu->group_name, 'url' => route($menu->route)])->values();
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
<body class="min-h-screen bg-background text-foreground" x-data="{ sidebarOpen: false, palette: false, query: '', active: 0 }"
    @keydown.window.ctrl.k.prevent="palette = true" @keydown.window.meta.k.prevent="palette = true">
    <div class="min-h-screen lg:grid lg:grid-cols-[16rem_minmax(0,1fr)]">
        <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false" x-transition.opacity.duration.200ms
            class="fixed inset-0 z-30 bg-foreground/40 lg:hidden"></div>

        <aside
            class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col border-r border-border bg-surface transition-transform duration-200 lg:sticky lg:top-0 lg:h-screen lg:translate-x-0"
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

                            <div x-show="open" x-cloak x-transition.opacity.duration.150ms class="mt-1 ml-5 space-y-1 border-l border-border pl-3">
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
                    @if ($paletteItems->isNotEmpty())
                        <button type="button" @click="palette = true; $nextTick(() => $refs.paletteInput.focus())"
                            class="btn btn-outline btn-sm hidden gap-2 text-muted-foreground sm:inline-flex" aria-label="Cari menu">
                            <x-heroicon-o-magnifying-glass class="size-4" />
                            Cari menu
                            <kbd>Ctrl K</kbd>
                        </button>
                    @endif

                    @include('partials.theme-toggle')

                    <div class="hidden h-8 w-px bg-border sm:block"></div>

                    @if ($user)
                        <div class="relative" x-data="{ open: false }" @click.outside="open = false"
                            @keydown.escape.window="open = false">
                            <button type="button" @click="open = ! open" :aria-expanded="open" aria-haspopup="menu"
                                class="flex items-center gap-2 rounded-lg px-2 py-1 transition-colors hover:bg-muted">
                                <span class="grid size-8 place-items-center rounded-full bg-secondary text-xs font-semibold text-secondary-foreground">
                                    {{ strtoupper(mb_substr($user->name, 0, 1)) }}
                                </span>
                                <span class="hidden text-left sm:block">
                                    <span class="block text-xs font-medium">{{ $user->name }}</span>
                                    <span class="block text-[11px] text-muted-foreground">{{ $user->role?->name ?? 'Tanpa role' }}</span>
                                </span>
                                <x-heroicon-o-chevron-down class="hidden size-4 text-muted-foreground sm:block" />
                            </button>

                            <div x-show="open" x-cloak role="menu"
                                x-transition:enter="transition duration-150 ease-out" x-transition:enter-start="opacity-0 -translate-y-1 scale-95" x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                x-transition:leave="transition duration-100 ease-in" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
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

            <main class="page-enter flex-1 px-4 py-6 sm:px-6 lg:px-8">
                @if (session('status'))
                    <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 6000)" x-show="show"
                        x-transition:leave="transition duration-200 ease-in" x-transition:leave-end="opacity-0 -translate-y-1"
                        class="relative mb-6 overflow-hidden rounded-lg">
                        <x-ui.alert variant="success">
                            <div class="flex items-start justify-between gap-3">
                                <span>{{ session('status') }}</span>
                                <button type="button" @click="show = false" class="-m-1 rounded p-1 opacity-70 transition-opacity hover:opacity-100" aria-label="Tutup pesan">
                                    <x-heroicon-o-x-mark class="size-4" />
                                </button>
                            </div>
                        </x-ui.alert>
                        <span class="pointer-events-none absolute inset-x-0 bottom-0 h-0.5 origin-left bg-success/60 motion-safe:animate-[toast-progress_6s_linear_forwards]"></span>
                    </div>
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
    <div x-data x-show="$store.confirm.open" x-cloak @keydown.escape.window="$store.confirm.open = false"
        class="fixed inset-0 z-50 grid place-items-center px-4" role="alertdialog" aria-modal="true" aria-label="Konfirmasi">
        <div class="absolute inset-0 bg-foreground/40" @click="$store.confirm.open = false" x-show="$store.confirm.open" x-transition.opacity.duration.150ms></div>
        <div class="relative w-full max-w-sm rounded-xl border border-border bg-surface p-6 shadow-xl" x-show="$store.confirm.open"
            x-transition:enter="transition duration-150 ease-out" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100">
            <div class="flex items-start gap-3">
                <div class="grid size-10 shrink-0 place-items-center rounded-full bg-danger/10 text-danger">
                    <x-heroicon-o-exclamation-triangle class="size-5" />
                </div>
                <div>
                    <h3 class="text-base font-semibold">Konfirmasi tindakan</h3>
                    <p class="mt-1 text-sm text-muted-foreground" x-text="$store.confirm.message"></p>
                </div>
            </div>
            <div class="mt-6 flex justify-end gap-2">
                <button type="button" class="btn btn-outline" @click="$store.confirm.open = false">Batal</button>
                <button type="button" class="btn btn-danger" @click="$store.confirm.accept()">Ya, lanjutkan</button>
            </div>
        </div>
    </div>

    @if ($paletteItems->isNotEmpty())
        <div x-show="palette" x-cloak x-effect="if (palette) { query = ''; active = 0; $nextTick(() => $refs.paletteInput.focus()) }"
            @keydown.escape.window="palette = false" class="fixed inset-0 z-50 grid place-items-start justify-center px-4 pt-[15vh]"
            role="dialog" aria-modal="true" aria-label="Cari menu"
            x-data="{
                items: @js($paletteItems),
                get results() { const q = this.query.trim().toLowerCase(); return q ? this.items.filter(i => (i.label + ' ' + i.group).toLowerCase().includes(q)) : this.items },
                go() { const r = this.results[this.active]; if (r) window.location = r.url },
            }">
            <div class="absolute inset-0 bg-foreground/40" @click="palette = false" x-show="palette" x-transition.opacity.duration.150ms></div>

            <div class="relative w-full max-w-lg overflow-hidden rounded-xl border border-border bg-surface shadow-xl"
                x-show="palette" x-transition:enter="transition duration-150 ease-out"
                x-transition:enter-start="opacity-0 scale-95 -translate-y-2" x-transition:enter-end="opacity-100 scale-100 translate-y-0">
                <div class="flex items-center gap-3 border-b border-border px-4">
                    <x-heroicon-o-magnifying-glass class="size-5 text-muted-foreground" />
                    <input type="text" x-ref="paletteInput" x-model="query" @input="active = 0" placeholder="Cari halaman atau menu"
                        @keydown.down.prevent="active = Math.min(active + 1, results.length - 1)"
                        @keydown.up.prevent="active = Math.max(active - 1, 0)" @keydown.enter.prevent="go()"
                        class="h-12 w-full border-0 bg-transparent text-sm text-foreground outline-none placeholder:text-muted-foreground focus:ring-0">
                    <kbd>Esc</kbd>
                </div>

                <ul class="max-h-80 overflow-y-auto p-2" role="listbox">
                    <template x-for="(item, index) in results" :key="item.url">
                        <li role="option" :aria-selected="index === active">
                            <a :href="item.url" @mouseenter="active = index"
                                class="flex items-center justify-between rounded-lg px-3 py-2 text-sm transition-colors"
                                :class="index === active ? 'bg-primary/10 text-primary' : 'text-foreground'">
                                <span x-text="item.label"></span>
                                <span class="text-xs text-muted-foreground" x-text="item.group"></span>
                            </a>
                        </li>
                    </template>

                    <li x-show="results.length === 0" class="px-3 py-6 text-center text-sm text-muted-foreground">
                        Tidak ada menu yang cocok.
                    </li>
                </ul>
            </div>
        </div>
    @endif
</body>
</html>
