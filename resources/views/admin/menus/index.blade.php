<x-layouts.app title="Menu">
    @php
        $canEdit = auth()->user()->can(\App\Enums\Permission::SettingsUpdate->value);
    @endphp

    <div class="space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-semibold tracking-tight">Menu navigasi</h2>
                <p class="mt-1 text-sm text-muted-foreground">
                    Urutkan menu sidebar dengan tombol panah. Urutan hanya berpindah di dalam grupnya (mis. Pengguna, Peran, dan Berkas di grup Data Master). Menu inti tetap tampil dan tidak dapat disembunyikan.
                </p>
            </div>

            <x-ui.button variant="outline" :href="route('admin.settings.index')">Kembali ke pengaturan</x-ui.button>
        </div>

        @error('menu')
            <x-ui.alert variant="danger">{{ $message }}</x-ui.alert>
        @enderror

        <x-ui.card bodyClass="p-0">
            <div class="overflow-x-auto">
                <table class="responsive-table w-full text-left text-sm">
                    <thead class="border-b border-border bg-muted/50 text-xs text-muted-foreground">
                        <tr>
                            <th class="px-6 py-3 font-medium">Urutan</th>
                            <th class="px-6 py-3 font-medium">Menu</th>
                            <th class="px-6 py-3 font-medium">Grup</th>
                            <th class="px-6 py-3 font-medium">Status</th>
                            <th class="px-6 py-3 text-right font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @foreach ($menus as $menu)
                            @php
                                $groupMenus = $menus->where('group_name', $menu->group_name)->values();
                                $isFirst = $groupMenus->first()->is($menu);
                                $isLast = $groupMenus->last()->is($menu);
                            @endphp
                            <tr id="menu-{{ $menu->slug }}" class="{{ $menu->is_visible ? '' : 'opacity-60' }}">
                                <td class="px-6 py-4 font-mono text-xs text-muted-foreground tabular-nums">{{ $menu->sort_order }}</td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-2">
                                        <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-muted text-muted-foreground"><x-dynamic-component :component="$menu->icon" class="size-4" /></span>
                                        <div>
                                            <p class="font-medium">{{ $menu->label }}</p>
                                            <p class="text-xs text-muted-foreground">{{ $menu->route }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-muted-foreground">{{ $menu->group_name }}</td>
                                <td class="px-6 py-4">
                                    <div class="flex flex-wrap gap-1">
                                        @if ($menu->is_core)
                                            <x-ui.badge variant="warning">Inti</x-ui.badge>
                                        @endif

                                        <x-ui.badge :variant="$menu->is_visible ? 'success' : 'secondary'">
                                            {{ $menu->is_visible ? 'Tampil' : 'Disembunyikan' }}
                                        </x-ui.badge>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center justify-end gap-1">
                                        @if ($canEdit)
                                            @foreach (['up' => ['Naik', 'heroicon-o-arrow-up'], 'down' => ['Turun', 'heroicon-o-arrow-down']] as $direction => [$text, $icon])
                                                @php($edge = $direction === 'up' ? $isFirst : $isLast)
                                                <form method="POST" action="{{ route('admin.menus.move', [$menu, $direction]) }}">
                                                    @csrf
                                                    <button type="submit" class="btn btn-ghost btn-sm px-2" @disabled($edge) @if ($edge) data-edge="true" @endif
                                                        title="{{ $edge ? 'Sudah paling '.($direction === 'up' ? 'atas' : 'bawah').' di grup '.$menu->group_name : $text }}"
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
                                        @else
                                            <span class="text-xs text-muted-foreground">—</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-ui.card>
    </div>
</x-layouts.app>
