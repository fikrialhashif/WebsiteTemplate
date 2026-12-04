<x-layouts.app title="Riwayat sesi">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-xl font-semibold tracking-tight">Riwayat sesi</h2>
                <p class="mt-1 text-sm text-muted-foreground">Catatan masuk dan keluar semua pengguna, dari yang terbaru.</p>
            </div>
            <x-ui.button variant="outline" :href="route('admin.sessions.index')"><x-heroicon-o-arrow-left class="size-4" />Sesi aktif</x-ui.button>
        </div>

        <x-ui.card bodyClass="p-0">
            <div class="overflow-x-auto">
                <table class="responsive-table w-full text-left text-sm">
                    <thead class="border-b border-border bg-muted/50 text-xs text-muted-foreground">
                        <tr>
                            <th class="px-6 py-3 font-medium">Waktu</th>
                            <th class="px-6 py-3 font-medium">Pengguna</th>
                            <th class="px-6 py-3 font-medium">Peristiwa</th>
                            <th class="px-6 py-3 font-medium">Peramban / OS</th>
                            <th class="px-6 py-3 font-medium">IP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @forelse ($events as $event)
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap text-muted-foreground">
                                    {{ $event->created_at?->translatedFormat('d M Y H:i') }}
                                    <span class="block text-xs">{{ $event->created_at?->diffForHumans() }}</span>
                                </td>
                                <td class="px-6 py-4">
                                    <p class="font-medium">{{ $event->causer?->name ?? 'Pengguna dihapus' }}</p>
                                    <p class="text-xs text-muted-foreground">{{ $event->causer?->email }}</p>
                                </td>
                                <td class="px-6 py-4">
                                    @if ($event->description === 'login.success')
                                        <x-ui.badge variant="success">Masuk</x-ui.badge>
                                    @else
                                        <x-ui.badge variant="secondary">Keluar</x-ui.badge>
                                    @endif
                                </td>
                                <td class="px-6 py-4">{{ $event->client['browser'] }} / {{ $event->client['os'] }}</td>
                                <td class="px-6 py-4 font-mono text-xs text-muted-foreground">{{ $event->ip ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-6 py-10 text-center text-sm text-muted-foreground">Belum ada riwayat.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-ui.card>

        {{ $events->links() }}
    </div>
</x-layouts.app>
