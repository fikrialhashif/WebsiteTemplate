<x-layouts.app title="Peran">
    <div class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-xl font-semibold tracking-tight">Peran</h2>
                <p class="mt-1 text-sm text-muted-foreground">Peran sistem dan izin yang melekat padanya.</p>
            </div>

            @if (auth()->user()->can(\App\Enums\Permission::RolesManage->value))
                <x-ui.button :href="route('admin.roles.create')">
                    <x-heroicon-o-plus class="size-4" />
                    Tambah peran
                </x-ui.button>
            @endif
        </div>

        @error('role')
            <x-ui.alert variant="danger">{{ $message }}</x-ui.alert>
        @enderror

        <x-ui.card bodyClass="p-0">
            <div class="overflow-x-auto">
                <table class="responsive-table w-full text-left text-sm">
                    <thead class="border-b border-border bg-muted/50 text-xs text-muted-foreground">
                        <tr>
                            <th class="px-6 py-3 font-medium">Peran</th>
                            <th class="px-6 py-3 font-medium">Pengguna</th>
                            <th class="px-6 py-3 font-medium">Izin</th>
                            <th class="px-6 py-3 text-right font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @foreach ($roles as $role)
                            <tr>
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-2">
                                        <p class="font-medium">{{ $role->name }}</p>
                                        @if ($role->is_protected)
                                            <x-ui.badge variant="warning">Sistem</x-ui.badge>
                                        @endif
                                    </div>
                                    <p class="text-xs text-muted-foreground">{{ $role->slug }}</p>
                                </td>
                                <td class="px-6 py-4 text-muted-foreground">{{ $role->users_count }}</td>
                                <td class="px-6 py-4 text-muted-foreground">
                                    {{ $role->permissions ? count($role->permissions) : 0 }} izin
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center justify-end gap-2">
                                        @if (! $role->is_protected && auth()->user()->can(\App\Enums\Permission::RolesManage->value))
                                            <x-ui.button variant="outline" size="sm"
                                                :href="route('admin.roles.edit', $role)">Ubah izin</x-ui.button>

                                            @if ($role->users_count === 0)
                                                <form method="POST" action="{{ route('admin.roles.destroy', $role) }}"
                                                    data-confirm="Hapus peran {{ $role->name }}? Tindakan ini tidak dapat dibatalkan.">
                                                    @csrf
                                                    @method('DELETE')
                                                    <x-ui.button type="submit" variant="danger" size="sm">Hapus</x-ui.button>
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
