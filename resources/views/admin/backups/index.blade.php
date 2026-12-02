<x-layouts.app title="Backup database">
    <div class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h2 class="text-xl font-semibold tracking-tight">Backup database</h2>
                <p class="mt-1 max-w-2xl text-sm text-muted-foreground">
                    Backup dijalankan lewat antrean, disimpan terenkripsi di disk privat, dan dibersihkan otomatis oleh retensi.
                </p>
            </div>

            @if (auth()->user()->can(\App\Enums\Permission::BackupsManage->value))
                <form method="POST" action="{{ route('admin.backups.store') }}">
                    @csrf
                    <x-ui.button type="submit">
                        <x-heroicon-o-circle-stack class="size-4" />
                        Buat backup
                    </x-ui.button>
                </form>
            @endif
        </div>

        <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_22rem]">
            <x-ui.alert variant="info">
                Backup manual masuk ke antrean. Halaman status akan diperbarui saat proses selesai.
            </x-ui.alert>

            <x-ui.card title="Kunci backup" description="Fingerprint kunci file terpisah dari APP_KEY.">
                @if ($fingerprint)
                    <p class="font-mono text-xs leading-relaxed break-all text-muted-foreground">{{ $fingerprint }}</p>
                @else
                    <p class="text-sm text-muted-foreground">Belum dibuat. Kunci dibuat otomatis saat backup pertama.</p>
                @endif
            </x-ui.card>
        </div>

        <x-ui.card bodyClass="p-0">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-border bg-muted/50 text-xs tracking-wide text-muted-foreground uppercase">
                        <tr>
                            <th class="px-6 py-3 font-medium">File</th>
                            <th class="px-6 py-3 font-medium">Status</th>
                            <th class="px-6 py-3 font-medium">Jenis</th>
                            <th class="px-6 py-3 font-medium">Ukuran</th>
                            <th class="px-6 py-3 font-medium">Dibuat</th>
                            <th class="px-6 py-3 font-medium"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @forelse ($backups as $backup)
                            @php
                                $variant = match ($backup->status) {
                                    'success' => 'success',
                                    'failed' => 'danger',
                                    default => 'warning',
                                };
                            @endphp

                            <tr>
                                <td class="px-6 py-4">
                                    <p class="font-mono text-xs break-all">{{ $backup->filename }}</p>
                                    <p class="mt-1 text-xs text-muted-foreground">
                                        {{ $backup->database_name ?? 'Database tidak diketahui' }}
                                    </p>
                                </td>
                                <td class="px-6 py-4">
                                    <x-ui.badge :variant="$variant">{{ $backup->status }}</x-ui.badge>
                                    @if ($backup->error)
                                        <p class="mt-1 max-w-xs text-xs text-danger">{{ \Illuminate\Support\Str::limit($backup->error, 80) }}</p>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-muted-foreground">
                                    {{ $backup->trigger_type }}
                                    <span class="block text-xs">{{ $backup->method ?? 'menunggu' }}</span>
                                </td>
                                <td class="px-6 py-4 text-muted-foreground">
                                    {{ $backup->size > 0 ? \Illuminate\Support\Number::fileSize($backup->size, precision: 1) : '—' }}
                                </td>
                                <td class="px-6 py-4 text-muted-foreground">
                                    {{ $backup->created_at?->format('d M Y H:i') ?? '—' }}
                                    <span class="block text-xs">{{ $backup->creator?->name ?? 'Sistem' }}</span>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <x-ui.button variant="outline" size="sm" :href="route('admin.backups.show', $backup)">
                                        Detail
                                    </x-ui.button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center">
                                    <p class="text-sm font-medium">Belum ada backup.</p>
                                    <p class="mt-1 text-sm text-muted-foreground">Buat backup pertama untuk memulai riwayat.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-ui.card>

        {{ $backups->links() }}
    </div>
</x-layouts.app>
