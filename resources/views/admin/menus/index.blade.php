<x-layouts.app title="Menu">
    @php
        $canEdit = auth()->user()->can(\App\Enums\Permission::SettingsUpdate->value);
        $groups = $menus->groupBy('group_name');
        $initialLayout = $groups->map(fn ($items, $name): array => ['name' => $name, 'menus' => $items->pluck('slug')->all()])->values();
    @endphp

    <div class="space-y-6"
        x-data="{
            dirty: false,
            layout: {{ \Illuminate\Support\Js::from($initialLayout) }},
            sync() {
                this.layout = [...this.$root.querySelectorAll('[data-menu-group]')].map((group) => ({
                    name: group.dataset.menuGroup,
                    menus: [...group.querySelectorAll('[data-slug]')].map((row) => row.dataset.slug),
                }));
                this.dirty = true;
            },
        }"
        @sorted="sync()"
        @beforeunload.window="if (dirty) { $event.preventDefault(); $event.returnValue = '' }">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-semibold tracking-tight">Menu navigasi</h2>
                <p class="mt-1 max-w-2xl text-sm text-muted-foreground">
                    @if ($canEdit)
                        Seret grup (induk) atau menu (anak) untuk mengubah susunan sidebar, lalu klik Simpan urutan. Menu juga bisa dipindah ke grup lain. Dengan tombol panah, urutan hanya berpindah di dalam grupnya. Menu inti tetap tampil dan tidak dapat disembunyikan.
                    @else
                        Susunan menu sidebar saat ini. Menu inti selalu tampil.
                    @endif
                </p>
            </div>

            <x-ui.button variant="outline" :href="route('admin.settings.index')">Kembali ke pengaturan</x-ui.button>
        </div>

        @error('menu')
            <x-ui.alert variant="danger">{{ $message }}</x-ui.alert>
        @enderror
        @error('layout')
            <x-ui.alert variant="danger">{{ $message }}</x-ui.alert>
        @enderror

        @if ($canEdit)
            <form method="POST" action="{{ route('admin.menus.order') }}"
                @submit="dirty = false"
                class="card sticky top-20 z-10 flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                @csrf
                @method('PUT')
                <input type="hidden" name="layout" data-menu-layout :value="JSON.stringify(layout)" value="{{ $initialLayout->toJson() }}">
                <p class="text-sm" :class="dirty ? 'font-medium text-warning' : 'text-muted-foreground'"
                    x-text="dirty ? 'Ada perubahan yang belum disimpan.' : 'Seret untuk mengubah susunan.'">Seret untuk mengubah susunan.</p>
                <div class="flex gap-2">
                    <x-ui.button variant="outline" size="sm" type="button" x-show="dirty" x-cloak @click="window.location.reload()">Batalkan</x-ui.button>
                    <x-ui.button type="submit" size="sm" x-bind:disabled="! dirty" x-bind:class="dirty ? '' : 'opacity-60'" disabled>Simpan urutan</x-ui.button>
                </div>
            </form>
        @endif

        <x-ui.sortable :options="['handle' => '[data-group-handle]', 'draggable' => '[data-menu-group]', 'animation' => 150, 'ghostClass' => 'opacity-40']" class="space-y-4">
            @foreach ($groups as $groupName => $groupMenus)
                <section data-menu-group="{{ $groupName }}" class="card overflow-hidden">
                    <header class="flex items-center gap-3 border-b border-border bg-muted/50 px-4 py-3">
                        @if ($canEdit)
                            <span data-group-handle class="cursor-grab touch-none text-muted-foreground hover:text-foreground active:cursor-grabbing" title="Seret grup" aria-label="Seret grup {{ $groupName }}">
                                <x-heroicon-o-bars-3 class="size-5" />
                            </span>
                        @endif
                        <h3 class="text-sm font-semibold">{{ $groupName }}</h3>
                        <x-ui.badge variant="secondary">{{ $groupMenus->count() }} menu</x-ui.badge>
                    </header>

                    <x-ui.sortable :options="['group' => 'menus', 'handle' => '[data-handle]', 'draggable' => '[data-slug]', 'animation' => 150, 'ghostClass' => 'opacity-40']" class="min-h-12 divide-y divide-border">
                        @foreach ($groupMenus as $menu)
                            @php
                                $isFirst = $groupMenus->first()->is($menu);
                                $isLast = $groupMenus->last()->is($menu);
                            @endphp
                            <div id="menu-{{ $menu->slug }}" data-slug="{{ $menu->slug }}"
                                class="flex flex-wrap items-center gap-3 bg-surface px-4 py-3 {{ $menu->is_visible ? '' : 'opacity-60' }}">
                                @if ($canEdit)
                                    <span data-handle class="cursor-grab touch-none text-muted-foreground hover:text-foreground active:cursor-grabbing" title="Seret menu" aria-label="Seret menu {{ $menu->label }}">
                                        <x-heroicon-o-bars-3 class="size-5" />
                                    </span>
                                @endif

                                <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-muted text-muted-foreground"><x-dynamic-component :component="$menu->icon" class="size-4" /></span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-medium">{{ $menu->label }}</p>
                                    <p class="truncate text-xs text-muted-foreground">{{ $menu->route }}</p>
                                </div>

                                <div class="flex flex-wrap gap-1">
                                    @if ($menu->is_core)
                                        <x-ui.badge variant="warning">Inti</x-ui.badge>
                                    @endif
                                    <x-ui.badge :variant="$menu->is_visible ? 'success' : 'secondary'">
                                        {{ $menu->is_visible ? 'Tampil' : 'Disembunyikan' }}
                                    </x-ui.badge>
                                </div>

                                @if ($canEdit)
                                    <div class="flex items-center gap-1">
                                        @foreach (['up' => ['Naik', 'heroicon-o-arrow-up'], 'down' => ['Turun', 'heroicon-o-arrow-down']] as $direction => [$text, $icon])
                                            @php($edge = $direction === 'up' ? $isFirst : $isLast)
                                            <form method="POST" action="{{ route('admin.menus.move', [$menu, $direction]) }}">
                                                @csrf
                                                <button type="submit" class="btn btn-ghost btn-sm px-2" @disabled($edge) @if ($edge) data-edge="true" @endif
                                                    title="{{ $edge ? 'Sudah paling '.($direction === 'up' ? 'atas' : 'bawah').' di grup '.$groupName : $text }}"
                                                    aria-label="{{ $text }}: {{ $menu->label }}">
                                                    <x-dynamic-component :component="$icon" class="size-4" />
                                                </button>
                                            </form>
                                        @endforeach

                                        @if (! $menu->is_core)
                                            <form method="POST" action="{{ route('admin.menus.toggle', $menu) }}" class="ml-2">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-outline btn-sm">
                                                    <x-dynamic-component :component="$menu->is_visible ? 'heroicon-o-eye-slash' : 'heroicon-o-eye'" class="size-4" />
                                                    {{ $menu->is_visible ? 'Sembunyikan' : 'Tampilkan' }}
                                                </button>
                                            </form>
                                        @else
                                            <span class="ml-2 inline-flex items-center gap-1 text-xs text-muted-foreground" title="Menu inti selalu tampil">
                                                <x-heroicon-o-lock-closed class="size-4" />Terkunci
                                            </span>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </x-ui.sortable>
                </section>
            @endforeach
        </x-ui.sortable>
    </div>
</x-layouts.app>
