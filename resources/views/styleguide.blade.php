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

        <x-ui.card title="Token warna" description="Semua komponen memakai token ini, jadi mengubah tema di Pengaturan → Tampilan otomatis mengubah seluruh sistem.">
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-6">
                @foreach (['background' => 'Latar', 'surface' => 'Permukaan', 'muted' => 'Redam', 'border' => 'Garis tepi', 'primary' => 'Utama', 'secondary' => 'Sekunder', 'success' => 'Berhasil', 'warning' => 'Peringatan', 'danger' => 'Bahaya', 'info' => 'Info'] as $token => $label)
                    <div>
                        <div class="h-12 rounded-lg border border-border" style="background: var(--{{ $token }})"></div>
                        <p class="mt-1.5 text-xs font-medium">{{ $label }}</p>
                        <p class="font-mono text-[11px] text-muted-foreground">--{{ $token }}</p>
                    </div>
                @endforeach
            </div>
        </x-ui.card>

        <div class="grid gap-6 lg:grid-cols-2">
            <x-ui.card title="Sakelar" description="Untuk pengaturan on/off; tetap berupa checkbox biasa.">
                <div class="space-y-4">
                    <x-ui.toggle name="demo_on" label="Notifikasi email" description="Contoh sakelar aktif." :checked="true" />
                    <x-ui.toggle name="demo_off" label="Mode pemeliharaan" description="Contoh sakelar mati." />
                    <x-ui.toggle name="demo_disabled" label="Tidak dapat diubah" :disabled="true" />
                </div>
            </x-ui.card>

            <x-ui.card title="Dialog konfirmasi & pintasan" description="Beri atribut data-confirm pada form mana pun untuk menampilkan dialog ini.">
                <form method="GET" action="{{ route('styleguide') }}" data-confirm="Ini contoh dialog konfirmasi. Lanjutkan tindakan?" class="flex flex-wrap items-center gap-3">
                    <x-ui.button type="submit" variant="danger">Coba dialog hapus</x-ui.button>
                    <p class="text-xs text-muted-foreground">Tekan <kbd>Ctrl</kbd> <kbd>K</kbd> untuk membuka pencarian menu.</p>
                </form>
            </x-ui.card>
        </div>

        <x-ui.card title="Unggah berkas" description="Pemilih satu berkas dan banyak berkas dengan pratinjau serta tombol batal.">
            <div class="grid gap-6 lg:grid-cols-2">
                <div>
                    <p class="label">Satu berkas (dengan pratinjau gambar)</p>
                    <x-ui.file name="demo_file" accept=".jpg,.jpeg,.png,.webp" preview />
                </div>
                <div>
                    <p class="label">Banyak berkas</p>
                    <x-ui.file-list name="files" />
                </div>
            </div>
        </x-ui.card>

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
