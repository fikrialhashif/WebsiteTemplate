<x-layouts.app title="Log aktivitas">
    <div class="space-y-6">
        <div>
            <h2 class="text-xl font-semibold tracking-tight">Log aktivitas</h2>
            <p class="mt-1 text-sm text-muted-foreground">
                Catatan aktivitas bersifat hanya-baca. Perubahan dan penghapusan ditolak oleh sistem.
            </p>
        </div>

        <x-ui.alert variant="info">Isian sensitif seperti kata sandi, token, dan rahasia sudah diredaksi.</x-ui.alert>

        <x-ui.card bodyClass="p-0">
            <div class="overflow-x-auto">
                <table class="responsive-table w-full text-left text-sm">
                    <thead class="border-b border-border bg-muted/50 text-xs tracking-wide text-muted-foreground uppercase">
                        <tr>
                            <th class="px-6 py-3 font-medium">Waktu</th>
                            <th class="px-6 py-3 font-medium">Aktivitas</th>
                            <th class="px-6 py-3 font-medium">Pelaku</th>
                            <th class="px-6 py-3 font-medium">Perubahan</th>
                            <th class="px-6 py-3 font-medium">IP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @forelse ($activities as $activity)
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap text-muted-foreground">
                                    {{ $activity->created_at?->translatedFormat('d M Y H:i') }}
                                </td>
                                <td class="px-6 py-4">
                                    <p class="font-medium">{{ \App\Support\Label::activity($activity->description) }}</p>
                                    <p class="font-mono text-xs text-muted-foreground">{{ $activity->description }}</p>
                                </td>
                                <td class="px-6 py-4 text-muted-foreground">
                                    {{ $activity->causer?->name ?? 'Sistem' }}
                                </td>
                                <td class="px-6 py-4">
                                    <x-ui.badge variant="secondary">{{ $activity->event ? \App\Support\Label::status($activity->event) : '—' }}</x-ui.badge>
                                </td>
                                <td class="px-6 py-4 text-muted-foreground">
                                    {{ $activity->ip ?? ($activity->properties['ip'] ?? '—') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-10 text-center text-sm text-muted-foreground">
                                    Belum ada aktivitas.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-ui.card>

        {{ $activities->links() }}
    </div>
</x-layouts.app>
