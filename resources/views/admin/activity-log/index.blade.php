<x-layouts.app title="Log aktivitas">
    <div class="space-y-6">
        <div>
            <h2 class="text-xl font-semibold tracking-tight">Log aktivitas</h2>
            <p class="mt-1 text-sm text-muted-foreground">
                Catatan aktivitas bersifat hanya-baca. Perubahan dan penghapusan ditolak oleh sistem.
            </p>
        </div>

        <x-ui.alert variant="info">Isian sensitif seperti kata sandi, token, dan rahasia sudah diredaksi.</x-ui.alert>

        <form method="GET" action="{{ route('admin.activity-log.index') }}" class="card flex flex-wrap items-end gap-3 p-4">
            <div class="min-w-40 flex-1">
                <label for="kategori" class="label">Kategori</label>
                <select id="kategori" name="kategori" class="input">
                    <option value="">Semua kategori</option>
                    @foreach ($categories as $code => $label)
                        <option value="{{ $code }}" @selected($filters['kategori'] === (string) $code)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <x-ui.input name="dari" type="date" label="Dari tanggal" :value="$filters['dari']" />
            <x-ui.input name="sampai" type="date" label="Sampai tanggal" :value="$filters['sampai']" />
            <div class="flex gap-2">
                <x-ui.button type="submit">Terapkan</x-ui.button>
                @if (array_filter($filters))
                    <x-ui.button variant="outline" :href="route('admin.activity-log.index')">Atur ulang</x-ui.button>
                @endif
            </div>
        </form>

        <x-ui.card bodyClass="p-0">
            <div class="overflow-x-auto">
                <table class="responsive-table w-full text-left text-sm">
                    <thead class="border-b border-border bg-muted/50 text-xs text-muted-foreground">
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
                            <tr x-data="{ open: false }">
                                <td class="px-6 py-4 whitespace-nowrap text-muted-foreground">
                                    {{ $activity->created_at?->translatedFormat('d M Y H:i') }}
                                    <span class="block text-xs">{{ $activity->created_at?->diffForHumans() }}</span>
                                </td>
                                <td class="px-6 py-4">
                                    <p class="font-medium">{{ \App\Support\Label::activity($activity->description) }}</p>
                                    <p class="font-mono text-xs text-muted-foreground">{{ $activity->description }}</p>

                                    @if ($activity->properties?->isNotEmpty())
                                        <button type="button" @click="open = ! open" :aria-expanded="open"
                                            class="mt-1 inline-flex items-center gap-1 text-xs text-primary hover:underline">
                                            <x-heroicon-o-chevron-right class="size-3 transition-transform" ::class="open ? 'rotate-90' : ''" />
                                            <span x-text="open ? 'Sembunyikan detail' : 'Lihat detail'">Lihat detail</span>
                                        </button>
                                        <dl x-show="open" x-cloak x-transition.opacity class="mt-2 max-w-md space-y-1 rounded-lg bg-muted px-3 py-2 text-xs">
                                            @foreach ($activity->properties as $key => $value)
                                                <div class="flex gap-2">
                                                    <dt class="shrink-0 font-medium">{{ $key }}</dt>
                                                    <dd class="min-w-0 break-words text-muted-foreground">{{ is_scalar($value) || $value === null ? (string) $value : json_encode($value, JSON_UNESCAPED_UNICODE) }}</dd>
                                                </div>
                                            @endforeach
                                        </dl>
                                    @endif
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
