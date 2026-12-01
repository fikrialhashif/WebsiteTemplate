<x-layouts.app title="Activity log">
    <div class="space-y-6">
        <div>
            <h2 class="text-xl font-semibold tracking-tight">Activity log</h2>
            <p class="mt-1 text-sm text-muted-foreground">
                Catatan aktivitas bersifat read-only. Perubahan dan penghapusan ditolak oleh sistem.
            </p>
        </div>

        <x-ui.alert variant="info">Field sensitif seperti password, token, dan secret sudah diredaksi.</x-ui.alert>

        <x-ui.card bodyClass="p-0">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-border bg-muted/50 text-xs tracking-wide text-muted-foreground uppercase">
                        <tr>
                            <th class="px-6 py-3 font-medium">Waktu</th>
                            <th class="px-6 py-3 font-medium">Aktivitas</th>
                            <th class="px-6 py-3 font-medium">Pelaku</th>
                            <th class="px-6 py-3 font-medium">Event</th>
                            <th class="px-6 py-3 font-medium">IP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @forelse ($activities as $activity)
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap text-muted-foreground">
                                    {{ $activity->created_at?->format('d M Y H:i') }}
                                </td>
                                <td class="px-6 py-4">
                                    <p class="font-medium">{{ $activity->description }}</p>
                                    <p class="text-xs text-muted-foreground">{{ $activity->log_name }}</p>
                                </td>
                                <td class="px-6 py-4 text-muted-foreground">
                                    {{ $activity->causer?->name ?? 'Sistem' }}
                                </td>
                                <td class="px-6 py-4">
                                    <x-ui.badge variant="secondary">{{ $activity->event ?? '—' }}</x-ui.badge>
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
