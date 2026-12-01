@php
    $themes = [
        'light' => 'Terang',
        'dark' => 'Gelap',
        'system' => 'Sistem',
    ];
@endphp

<div x-data="{ open: false }" class="relative">
    <button type="button" @click="open = !open" class="btn btn-ghost btn-sm" :aria-expanded="open"
        aria-label="Ubah tema">
        <x-heroicon-o-sun class="size-4" x-show="! $store.theme.isDark" />
        <x-heroicon-o-moon class="size-4" x-show="$store.theme.isDark" x-cloak />
        <span class="hidden sm:inline"
            x-text="{ light: 'Terang', dark: 'Gelap', system: 'Sistem' }[$store.theme.current]"></span>
        <x-heroicon-o-chevron-down class="size-3.5 opacity-60" />
    </button>

    <div x-show="open" x-cloak @click.outside="open = false"
        class="absolute right-0 z-50 mt-2 w-44 overflow-hidden rounded-lg border border-border bg-surface p-1 shadow-lg">
        @foreach ($themes as $value => $label)
            <button type="button" @click="$store.theme.set('{{ $value }}'); open = false"
                class="flex w-full items-center justify-between rounded-md px-3 py-2 text-left text-sm transition-colors hover:bg-muted"
                :class="$store.theme.current === '{{ $value }}' ? 'text-foreground' : 'text-muted-foreground'">
                <span>{{ $label }}</span>

                <x-heroicon-o-check class="size-4 text-primary"
                    x-show="$store.theme.current === '{{ $value }}'" x-cloak />
            </button>
        @endforeach
    </div>
</div>
