<x-layouts.app title="Pengguna">
    <div class="space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-semibold tracking-tight">Pengguna</h2>
                <p class="mt-1 text-sm text-muted-foreground">Kelola akun, peran, dan status aktif pengguna.</p>
            </div>

            @if (auth()->user()->can(\App\Enums\Permission::UsersCreate->value))
                <x-ui.button :href="route('admin.users.create')">
                    <x-heroicon-o-plus class="size-4" />
                    Tambah pengguna
                </x-ui.button>
            @endif
        </div>

        <x-ui.card bodyClass="p-0">
            <div class="overflow-x-auto">
                <table class="responsive-table w-full text-left text-sm">
                    <thead class="border-b border-border bg-muted/50 text-xs text-muted-foreground">
                        <tr>
                            <th class="px-6 py-3 font-medium">Pengguna</th>
                            <th class="px-6 py-3 font-medium">Peran</th>
                            <th class="px-6 py-3 font-medium">Status</th>
                            <th class="px-6 py-3 font-medium">Masuk terakhir</th>
                            <th class="px-6 py-3 text-right font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @forelse ($users as $user)
                            <tr>
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <span class="grid size-9 shrink-0 place-items-center rounded-full bg-muted text-xs font-semibold text-muted-foreground">{{ strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                                        <div class="min-w-0">
                                            <p class="truncate font-medium">{{ $user->name }}</p>
                                            <p class="truncate text-xs text-muted-foreground">{{ $user->email }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <x-ui.badge variant="secondary">{{ $user->role?->name ?? 'Tanpa role' }}</x-ui.badge>
                                </td>
                                <td class="px-6 py-4">
                                    @if (! $user->is_active)
                                        <x-ui.badge variant="danger">Nonaktif</x-ui.badge>
                                    @elseif ($user->locked_until?->isFuture())
                                        <x-ui.badge variant="warning">Terkunci</x-ui.badge>
                                    @else
                                        <x-ui.badge variant="success">Aktif</x-ui.badge>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-muted-foreground">
                                    {{ $user->last_login_at?->translatedFormat('d M Y H:i') ?? '—' }}
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center justify-end gap-2">
                                        @if (auth()->user()->can(\App\Enums\Permission::UsersUpdate->value))
                                            <x-ui.button variant="outline" size="sm"
                                                :href="route('admin.users.edit', $user)">Ubah</x-ui.button>
                                        @endif

                                        @if (auth()->user()->can(\App\Enums\Permission::UsersDelete->value) && ! auth()->user()->is($user))
                                            <form method="POST" action="{{ route('admin.users.destroy', $user) }}"
                                                data-confirm="Hapus pengguna ini? Tindakan ini tidak dapat dibatalkan.">
                                                @csrf
                                                @method('DELETE')
                                                <x-ui.button type="submit" variant="danger" size="sm">Hapus</x-ui.button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-10 text-center text-sm text-muted-foreground">
                                    Belum ada pengguna.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-ui.card>

        {{ $users->links() }}
    </div>
</x-layouts.app>
