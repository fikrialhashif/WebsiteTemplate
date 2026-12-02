<x-layouts.app title="Cadangan basis data">
    <div class="space-y-6" @if ($backups->contains(fn ($backup) => $backup->status === 'pending')) data-auto-refresh="5" @endif>
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h2 class="text-xl font-semibold tracking-tight">Cadangan basis data</h2>
                <p class="mt-1 max-w-2xl text-sm text-muted-foreground">
                    Cadangan dijalankan lewat antrean, disimpan terenkripsi di disk privat, dan dibersihkan otomatis oleh retensi.
                </p>
            </div>

            @if (auth()->user()->can(\App\Enums\Permission::BackupsManage->value))
                <form method="POST" action="{{ route('admin.backups.store') }}">
                    @csrf
                    <x-ui.button type="submit">
                        <x-heroicon-o-circle-stack class="size-4" />
                        Buat cadangan
                    </x-ui.button>
                </form>
            @endif
        </div>

        <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_22rem]">
            @if ($backups->contains(fn ($backup) => $backup->status === 'pending'))
                <x-ui.alert variant="info">
                    <span class="flex items-center gap-2">
                        <span class="size-2 animate-pulse rounded-full bg-info motion-reduce:animate-none"></span>
                        Ada cadangan yang sedang diproses. Halaman ini memuat ulang otomatis tiap 5 detik.
                    </span>
                </x-ui.alert>
            @else
                <x-ui.alert variant="info">
                    Cadangan manual masuk ke antrean dan berjalan di latar belakang. Daftar di bawah menunjukkan hasilnya.
                </x-ui.alert>
            @endif

            <x-ui.card title="Kunci cadangan" description="Sidik jari kunci berkas terpisah dari APP_KEY.">
                @if ($fingerprint)
                    <div x-data="{ copied: false }" class="flex items-start justify-between gap-3">
                        <p class="font-mono text-xs leading-relaxed break-all text-muted-foreground">{{ $fingerprint }}</p>
                        <button type="button" class="btn btn-outline btn-sm shrink-0"
                            @click="navigator.clipboard.writeText('{{ $fingerprint }}').then(() => { copied = true; setTimeout(() => copied = false, 1800) })"
                            :aria-label="copied ? 'Tersalin' : 'Salin sidik jari'">
                            <x-heroicon-o-clipboard class="size-4" x-show="! copied" />
                            <x-heroicon-o-check class="size-4 text-success" x-show="copied" x-cloak />
                        </button>
                    </div>
                @else
                    <p class="text-sm text-muted-foreground">Belum dibuat. Kunci dibuat otomatis saat cadangan pertama.</p>
                @endif
            </x-ui.card>
        </div>

        <x-ui.card bodyClass="p-0">
            <div class="overflow-x-auto">
                <table class="responsive-table w-full text-left text-sm">
                    <thead class="border-b border-border bg-muted/50 text-xs text-muted-foreground">
                        <tr>
                            <th class="px-6 py-3 font-medium">Berkas</th>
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
                                    <x-ui.badge :variant="$variant">
                                        <span class="size-1.5 rounded-full bg-current {{ $backup->status === 'pending' ? 'animate-pulse motion-reduce:animate-none' : '' }}"></span>
                                        {{ \App\Support\Label::status($backup->status) }}
                                    </x-ui.badge>
                                    @if ($backup->error)
                                        <p class="mt-1 max-w-xs text-xs text-danger">{{ \Illuminate\Support\Str::limit($backup->error, 80) }}</p>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-muted-foreground">
                                    {{ $backup->trigger_type }}
                                    <span class="block text-xs">{{ $backup->method ?? 'menunggu' }}</span>
                                </td>
                                <td class="px-6 py-4 text-muted-foreground">
                                    {{ $backup->size > 0 ? \App\Support\Format::bytes($backup->size) : '—' }}
                                </td>
                                <td class="px-6 py-4 text-muted-foreground">
                                    <span title="{{ $backup->created_at?->translatedFormat('d M Y H:i') }}">{{ $backup->created_at?->translatedFormat('d M Y H:i') ?? '—' }}</span>
                                    <span class="block text-xs">{{ $backup->created_at?->diffForHumans() }} &middot; {{ $backup->creator?->name ?? 'Sistem' }}</span>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <x-ui.button variant="outline" size="sm" :href="route('admin.backups.show', $backup)">
                                        Rincian
                                    </x-ui.button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center">
                                    <p class="text-sm font-medium">Belum ada cadangan.</p>
                                    <p class="mt-1 text-sm text-muted-foreground">Buat cadangan pertama untuk memulai riwayat.</p>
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
