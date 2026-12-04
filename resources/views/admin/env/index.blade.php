<x-layouts.app title="Editor .env">
    @php
        $production = $environment === 'production';
        $fieldGroups = [
            'Aplikasi' => ['APP_URL', 'APP_DEBUG', 'LOG_LEVEL', 'SESSION_LIFETIME'],
            'Database' => ['DB_HOST', 'DB_PORT', 'DB_DATABASE', 'DB_USERNAME', 'DB_PASSWORD'],
            'Email' => array_values(array_filter($allowlist, fn (string $key): bool => str_starts_with($key, 'MAIL_'))),
        ];
        $covered = array_merge(...array_values($fieldGroups));
        $remaining = array_values(array_diff($allowlist, $covered));

        if ($remaining !== []) {
            $fieldGroups['Lainnya'] = $remaining;
        }

        $canEdit = auth()->user()->can(\App\Enums\Permission::EnvUpdate->value);
        $canRestore = auth()->user()->can(\App\Enums\Permission::EnvRestore->value);
    @endphp

    <div class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h2 class="text-xl font-semibold tracking-tight">Editor .env</h2>
                <p class="mt-1 max-w-2xl text-sm text-muted-foreground">
                    Perubahan disimpan ke berkas .env, divalidasi, lalu harus dikonfirmasi sebelum menjadi konfigurasi terakhir yang berfungsi.
                </p>
            </div>

            <x-ui.badge :variant="$production ? 'danger' : 'warning'">{{ $environment }}</x-ui.badge>
        </div>

        @if ($errors->any())
            <x-ui.alert variant="danger">
                <ul class="list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-ui.alert>
        @endif

        @if (session('warning'))
            <x-ui.alert variant="warning">{{ session('warning') }}</x-ui.alert>
        @endif

        @foreach ((array) session('warnings', []) as $item)
            <x-ui.alert variant="warning">{{ $item }}</x-ui.alert>
        @endforeach

        @if (session('changed_keys'))
            <x-ui.alert variant="info">
                Kunci berubah:
                <span class="font-mono text-xs">{{ implode(', ', session('changed_keys')) }}</span>
            </x-ui.alert>
        @endif

        @if (session('env_restore_changed_keys'))
            <x-ui.alert variant="info">
                Kunci berubah setelah pemulihan:
                <span class="font-mono text-xs">{{ implode(', ', session('env_restore_changed_keys')) ?: 'tidak ada' }}</span>
            </x-ui.alert>
        @endif

        @if ($environment === 'local')
            <x-ui.alert variant="warning">
                Anda menjalankan editor di lingkungan lokal. Salin berkas <code>.env</code> sebelum menyimpan perubahan.
            </x-ui.alert>
        @endif

        @if ($pending)
            <x-ui.card title="Menunggu konfirmasi"
                description="Konfirmasi harus dilakukan oleh pengguna yang menyimpan perubahan. Tanpa konfirmasi, sistem akan membatalkannya otomatis.">
                <div class="space-y-4">
                    <div>
                        <p class="text-sm font-medium">Kunci berubah</p>
                        <div class="mt-2 flex flex-wrap gap-1">
                            @foreach ($pending['changed_keys'] as $key)
                                <x-ui.badge variant="secondary">{{ $key }}</x-ui.badge>
                            @endforeach
                        </div>
                    </div>

                    <div data-expires-at="{{ $pending['expires_at']?->toIso8601String() }}"
                        x-data="{ left: 0, tick() { const end = Date.parse($el.dataset.expiresAt); this.left = Number.isNaN(end) ? 0 : Math.max(0, Math.round((end - Date.now()) / 1000)) } }"
                        x-init="tick(); setInterval(() => tick(), 1000)" class="space-y-2">
                        <p class="text-sm text-muted-foreground">
                            Kedaluwarsa pukul
                            <span class="font-medium">{{ $pending['expires_at']?->translatedFormat('H:i:s') ?? '-' }}</span>
                            &middot; sisa waktu
                            <span class="font-mono font-medium tabular-nums" :class="left < 60 ? 'text-danger' : 'text-foreground'"
                                x-text="String(Math.floor(left / 60)).padStart(2, '0') + ':' + String(left % 60).padStart(2, '0')">--:--</span>
                        </p>
                        <p x-show="left === 0" x-cloak class="text-sm text-danger">Waktu habis. Muat ulang halaman; sistem membatalkan perubahan otomatis.</p>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <form method="POST" action="{{ route('admin.env.confirm') }}">
                            @csrf
                            <x-ui.button type="submit">Konfirmasi perubahan</x-ui.button>
                        </form>

                        <form method="POST" action="{{ route('admin.env.rollback') }}">
                            @csrf
                            <x-ui.button type="submit" variant="danger">Batalkan sekarang</x-ui.button>
                        </form>
                    </div>
                </div>
            </x-ui.card>
        @else
            <div class="space-y-6">
                @foreach ($fieldGroups as $group => $keys)
                    {{-- Satu form per kartu: menyimpan sebuah kartu tidak menyentuh kunci kartu lain. --}}
                    <form method="POST" action="{{ route('admin.env.update') }}" data-track data-env-group="{{ $group }}"
                        x-data="{ changed: new Set() }"
                        @input="const el = $event.target; if (el.name?.startsWith('values[')) { (el.value !== el.defaultValue ? changed.add(el.name) : changed.delete(el.name)); changed = new Set(changed) }">
                        @csrf
                        <input type="hidden" name="expected_hash" value="{{ $hash }}">

                        <x-ui.card :title="$group">
                            <div class="grid gap-4 sm:grid-cols-2">
                                @foreach ($keys as $key)
                                    @php($isSecret = in_array($key, $secretKeys, true))

                                    @if ($isSecret)
                                        <div x-data="{ show: false }" class="relative">
                                            <label for="env-{{ $key }}" class="label">{{ $key }}</label>
                                            <input id="env-{{ $key }}" name="values[{{ $key }}]" :type="show ? 'text' : 'password'" type="password"
                                                value="" placeholder="Kosongkan jika tidak berubah"
                                                class="input pr-10" autocomplete="new-password"
                                                @disabled(! $canEdit)>
                                            <button type="button" @click="show = ! show" :aria-label="show ? 'Sembunyikan nilai' : 'Tampilkan nilai'"
                                                class="absolute right-2 top-[2.1rem] rounded p-1 text-muted-foreground transition-colors hover:text-foreground">
                                                <x-heroicon-o-eye class="size-5" x-show="! show" />
                                                <x-heroicon-o-eye-slash class="size-5" x-show="show" x-cloak />
                                            </button>

                                            <label class="mt-2 flex items-center gap-2 text-xs text-muted-foreground">
                                                <input type="checkbox" name="delete[]" value="{{ $key }}"
                                                    class="size-4 rounded border-border text-danger focus:ring-ring"
                                                    @disabled(! $canEdit)>
                                                Hapus nilai ini secara eksplisit
                                            </label>
                                        </div>
                                    @else
                                        <x-ui.input :name="'values['.$key.']'" :label="$key" :value="$values[$key] ?? ''"
                                            :readonly="! $canEdit" />
                                    @endif
                                @endforeach
                            </div>

                            @if ($group === 'Database')
                                <label class="mt-4 flex items-start gap-2 text-sm text-muted-foreground">
                                    <input type="checkbox" name="allow_empty_database" value="1"
                                        class="mt-0.5 size-4 rounded border-border text-primary focus:ring-ring"
                                        @disabled(! $canEdit)>
                                    Izinkan basis data kosong (tanpa tabel <code>migrations</code>/<code>users</code>).
                                </label>
                            @endif

                            @if ($canEdit)
                                <div class="mt-5 flex flex-wrap items-center gap-3 border-t border-border pt-4">
                                    <p class="mr-auto text-sm text-muted-foreground" x-text="changed.size ? changed.size + ' kunci diubah' : 'Belum ada perubahan'">Belum ada perubahan</p>
                                    <x-ui.button type="submit" size="sm">Simpan {{ $group }}</x-ui.button>
                                </div>
                            @endif
                        </x-ui.card>
                    </form>
                @endforeach

                <x-ui.card title="Runtime terkunci"
                    description="Kunci berikut tidak dapat diubah dari editor karena memengaruhi proses aplikasi dan sesi.">
                    <dl class="grid gap-3 sm:grid-cols-2">
                        @foreach ($locked as $key)
                            <div>
                                <dt class="text-xs text-muted-foreground">{{ $key }}</dt>
                                <dd class="mt-1 font-mono text-sm break-all">
                                    @if (in_array($key, $secretKeys, true))
                                        Tersimpan (disembunyikan)
                                    @else
                                        {{ ($values[$key] ?? '') !== '' ? $values[$key] : '-' }}
                                    @endif
                                </dd>
                            </div>
                        @endforeach
                    </dl>
                </x-ui.card>

                @if ($canEdit)
                    <x-ui.button variant="outline" :href="route('admin.checklist.index')">Buka daftar periksa</x-ui.button>
                @endif
            </div>
        @endif

        @if (! $pending)
            <x-ui.card title="Pemulihan cadangan .env"
                description="Pemulihan membuat cadangan pra-pemulihan terlebih dahulu. Berkas cadangan disimpan terenkripsi.">
                @if ($backups->isEmpty())
                    <p class="text-sm text-muted-foreground">Belum ada cadangan .env tercatat.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="responsive-table w-full text-left text-sm">
                            <thead class="border-b border-border text-xs text-muted-foreground">
                                <tr>
                                    <th class="py-3 pr-4 font-medium">Berkas</th>
                                    <th class="py-3 pr-4 font-medium">Alasan</th>
                                    <th class="py-3 pr-4 font-medium">Dibuat</th>
                                    <th class="py-3 font-medium"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border">
                                @foreach ($backups as $backup)
                                    <tr>
                                        <td class="py-4 pr-4">
                                            <p class="font-mono text-xs break-all">{{ $backup->filename }}</p>
                                            @if ($backup->is_last_known_good)
                                                <x-ui.badge variant="success" class="mt-1">Konfigurasi terakhir yang berfungsi</x-ui.badge>
                                            @endif
                                        </td>
                                        <td class="py-4 pr-4 text-muted-foreground">{{ $backup->reason }}</td>
                                        <td class="py-4 pr-4 text-muted-foreground">
                                            {{ $backup->created_at?->translatedFormat('d M Y H:i') }}
                                        </td>
                                        <td class="py-4">
                                            @if ($canRestore)
                                                <form method="POST" action="{{ route('admin.env.restore') }}" class="space-y-2"
                                                    data-confirm="Pulihkan konfigurasi .env dari cadangan ini? Cadangan pra-pemulihan dibuat lebih dulu, dan aplikasi memakai nilai pulihan.">
                                                    @csrf
                                                    <input type="hidden" name="filename" value="{{ $backup->filename }}">

                                                    @if ($production)
                                                        <input name="confirm_environment" placeholder="Ketik production"
                                                            class="input input-sm" required>
                                                        <input name="confirm_filename" placeholder="Ketik nama berkas"
                                                            class="input input-sm" required>
                                                    @endif

                                                    <label class="flex items-center gap-2 text-xs text-muted-foreground">
                                                        <input type="checkbox" name="force_key_change" value="1"
                                                            class="size-4 rounded border-border text-primary focus:ring-ring">
                                                        Izinkan APP_KEY berubah
                                                    </label>

                                                    <x-ui.button type="submit" variant="outline" size="sm">Pulihkan</x-ui.button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-ui.card>
        @endif
    </div>
</x-layouts.app>
