<x-layouts.app title="Styleguide">
    <div class="space-y-8">
        <div>
            <h2 class="text-xl font-semibold tracking-tight">Styleguide</h2>
            <p class="mt-1 text-sm text-muted-foreground">
                Token desain dan komponen reusable. Semua warna mengikuti variabel CSS sehingga tema dapat diubah.
            </p>
        </div>

        <x-ui.card title="Button">
            <div class="flex flex-wrap items-center gap-3">
                <x-ui.button>Primary</x-ui.button>
                <x-ui.button variant="secondary">Secondary</x-ui.button>
                <x-ui.button variant="outline">Outline</x-ui.button>
                <x-ui.button variant="ghost">Ghost</x-ui.button>
                <x-ui.button variant="danger">Danger</x-ui.button>
                <x-ui.button disabled>Disabled</x-ui.button>
                <x-ui.button size="sm">Small</x-ui.button>
            </div>
        </x-ui.card>

        <div class="grid gap-6 lg:grid-cols-2">
            <x-ui.card title="Form">
                <div class="space-y-4">
                    <x-ui.input name="name" label="Nama lengkap" placeholder="Masukkan nama" />
                    <x-ui.input name="email" type="email" label="Email" placeholder="nama@contoh.com" />
                    <x-ui.input name="password" type="password" label="Password" placeholder="••••••••" />

                    <div>
                        <label for="role" class="label">Role</label>
                        <select id="role" name="role" class="input">
                            <option>superadmin</option>
                            <option>admin</option>
                            <option>user</option>
                        </select>
                    </div>
                </div>
            </x-ui.card>

            <x-ui.card title="Alert & badge">
                <div class="space-y-3">
                    <x-ui.alert variant="info">Informasi umum untuk pengguna.</x-ui.alert>
                    <x-ui.alert variant="success">Data berhasil disimpan.</x-ui.alert>
                    <x-ui.alert variant="warning">Periksa kembali konfigurasi.</x-ui.alert>
                    <x-ui.alert variant="danger">Terjadi kesalahan saat memproses.</x-ui.alert>
                </div>

                <div class="mt-5 flex flex-wrap gap-2">
                    <x-ui.badge>Primary</x-ui.badge>
                    <x-ui.badge variant="secondary">Secondary</x-ui.badge>
                    <x-ui.badge variant="success">Success</x-ui.badge>
                    <x-ui.badge variant="warning">Warning</x-ui.badge>
                    <x-ui.badge variant="danger">Danger</x-ui.badge>
                </div>
            </x-ui.card>
        </div>

        <x-ui.card title="Komponen JavaScript" description="Library terpasang dan dibundel melalui Vite.">
            <div class="grid gap-6 lg:grid-cols-2">
                <div>
                    <label class="label">Flatpickr</label>
                    <input type="text" class="input" placeholder="Pilih tanggal" x-data
                        x-init="window.flatpickr($el, { dateFormat: 'Y-m-d' })">
                </div>

                <div>
                    <label for="tags" class="label">Tom Select</label>
                    <select id="tags" multiple class="input" x-data x-init="new window.TomSelect($el)">
                        <option>Laravel</option>
                        <option>Tailwind</option>
                        <option>Alpine</option>
                    </select>
                </div>

                <div class="lg:col-span-2">
                    <p class="label">Sortable</p>
                    <ul class="space-y-2" x-data x-init="window.Sortable.create($el)">
                        @foreach (['Dashboard', 'Pengguna', 'Activity log', 'Pengaturan'] as $item)
                            <li class="flex cursor-grab items-center gap-3 rounded-lg border border-border bg-surface px-4 py-3 text-sm">
                                <x-heroicon-o-bars-3 class="size-4 text-muted-foreground" />
                                {{ $item }}
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="lg:col-span-2">
                    <p class="label">Dropzone</p>
                    <div class="rounded-lg border-2 border-dashed border-border p-8 text-center text-sm text-muted-foreground"
                        x-data
                        x-init="new window.Dropzone($el, { url: '#', maxFiles: 1, dictDefaultMessage: 'Letakkan file di sini atau klik untuk memilih' })">
                    </div>
                </div>
            </div>
        </x-ui.card>
    </div>
</x-layouts.app>
