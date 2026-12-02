<x-layouts.app title="Panduan gaya">
    <div class="space-y-8">
        <div>
            <h2 class="text-xl font-semibold tracking-tight">Panduan gaya</h2>
            <p class="mt-1 text-sm text-muted-foreground">
                Token desain dan komponen reusable. Semua warna mengikuti variabel CSS sehingga tema dapat diubah.
            </p>
        </div>

        <x-ui.card title="Tombol">
            <div class="flex flex-wrap items-center gap-3">
                <x-ui.button>Utama</x-ui.button>
                <x-ui.button variant="secondary">Sekunder</x-ui.button>
                <x-ui.button variant="outline">Garis tepi</x-ui.button>
                <x-ui.button variant="ghost">Polos</x-ui.button>
                <x-ui.button variant="danger">Bahaya</x-ui.button>
                <x-ui.button disabled>Nonaktif</x-ui.button>
                <x-ui.button size="sm">Kecil</x-ui.button>
            </div>
        </x-ui.card>

        <div class="grid gap-6 lg:grid-cols-2">
            <x-ui.card title="Formulir">
                <div class="space-y-4">
                    <x-ui.input name="name" label="Nama lengkap" placeholder="Masukkan nama" />
                    <x-ui.input name="email" type="email" label="Email" placeholder="nama@contoh.com" />
                    <x-ui.input name="password" type="password" label="Kata sandi" placeholder="••••••••" />

                    <div>
                        <label for="role" class="label">Peran</label>
                        <select id="role" name="role" class="input">
                            <option>superadmin</option>
                            <option>admin</option>
                            <option>user</option>
                        </select>
                    </div>
                </div>
            </x-ui.card>

            <x-ui.card title="Peringatan & lencana">
                <div class="space-y-3">
                    <x-ui.alert variant="info">Informasi umum untuk pengguna.</x-ui.alert>
                    <x-ui.alert variant="success">Data berhasil disimpan.</x-ui.alert>
                    <x-ui.alert variant="warning">Periksa kembali konfigurasi.</x-ui.alert>
                    <x-ui.alert variant="danger">Terjadi kesalahan saat memproses.</x-ui.alert>
                </div>

                <div class="mt-5 flex flex-wrap gap-2">
                    <x-ui.badge>Utama</x-ui.badge>
                    <x-ui.badge variant="secondary">Sekunder</x-ui.badge>
                    <x-ui.badge variant="success">Berhasil</x-ui.badge>
                    <x-ui.badge variant="warning">Peringatan</x-ui.badge>
                    <x-ui.badge variant="danger">Bahaya</x-ui.badge>
                </div>
            </x-ui.card>
        </div>

        <x-ui.card title="Komponen JavaScript" description="Library terpasang dan dibundel melalui Vite.">
            <div class="grid gap-6 lg:grid-cols-2">
                <x-ui.date-picker name="tanggal" label="Flatpickr" :options="['dateFormat' => 'Y-m-d']"
                    placeholder="Pilih tanggal" />

                <x-ui.select name="tags[]" label="Tom Select" multiple
                    :options="['Laravel' => 'Laravel', 'Tailwind' => 'Tailwind', 'Alpine' => 'Alpine']" />

                <div class="lg:col-span-2">
                    <p class="label">Sortable</p>
                    <x-ui.sortable class="space-y-2">
                        @foreach (['Dashboard', 'Pengguna', 'Activity log', 'Pengaturan'] as $item)
                            <div class="flex cursor-grab items-center gap-3 rounded-lg border border-border bg-surface px-4 py-3 text-sm">
                                <x-heroicon-o-bars-3 class="size-4 text-muted-foreground" />
                                {{ $item }}
                            </div>
                        @endforeach
                    </x-ui.sortable>
                </div>

                <div class="lg:col-span-2">
                    <p class="label">Dropzone</p>
                    <x-ui.dropzone :options="[
                        'url' => '#',
                        'maxFiles' => 1,
                        'dictDefaultMessage' => 'Letakkan berkas di sini atau klik untuk memilih',
                    ]" />
                </div>
            </div>
        </x-ui.card>
    </div>
</x-layouts.app>
