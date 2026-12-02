<x-layouts.app title="Menu">
    @php
        $canEdit = auth()->user()->can(\App\Enums\Permission::SettingsUpdate->value);
    @endphp

    <div class="space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-semibold tracking-tight">Menu navigasi</h2>
                <p class="mt-1 text-sm text-muted-foreground">
                    Urutkan menu sidebar. Menu core tetap tampil dan tidak dapat disembunyikan.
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
                    <thead class="border-b border-border bg-muted/50 text-xs tracking-wide text-muted-foreground uppercase">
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
                            <tr>
                                <td class="px-6 py-4 text-muted-foreground">{{ $menu->sort_order }}</td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-2">
                                        <x-dynamic-component :component="$menu->icon" class="size-4 text-muted-foreground" />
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
                                    <div class="flex flex-wrap items-center justify-end gap-2">
                                        @if ($canEdit)
                                            <form method="POST" action="{{ route('admin.menus.move', [$menu, 'up']) }}">
                                                @csrf
                                                <x-ui.button type="submit" variant="outline" size="sm">Naik</x-ui.button>
                                            </form>

                                            <form method="POST" action="{{ route('admin.menus.move', [$menu, 'down']) }}">
                                                @csrf
                                                <x-ui.button type="submit" variant="outline" size="sm">Turun</x-ui.button>
                                            </form>

                                            @if (! $menu->is_core)
                                                <form method="POST" action="{{ route('admin.menus.toggle', $menu) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <x-ui.button type="submit" variant="outline" size="sm">
                                                        {{ $menu->is_visible ? 'Sembunyikan' : 'Tampilkan' }}
                                                    </x-ui.button>
                                                </form>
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
