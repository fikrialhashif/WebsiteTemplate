<x-layouts.app title="Pengaturan">
    @php
        $canEdit = auth()->user()->can(\App\Enums\Permission::SettingsUpdate->value);
        $canSecurity = auth()->user()->can(\App\Enums\Permission::SecurityUpdate->value);
    @endphp

    <div class="mx-auto max-w-3xl space-y-6">
        <div>
            <h2 class="text-xl font-semibold tracking-tight">Pengaturan</h2>
            <p class="mt-1 text-sm text-muted-foreground">Branding, notifikasi email, dan konfigurasi tampilan.</p>
        </div>

        <x-ui.card title="Maintenance mode" description="Saat aktif, pengguna non-superadmin melihat halaman maintenance dan sesi mereka dikeluarkan.">
            <form method="POST" action="{{ route('admin.settings.maintenance') }}" class="flex items-center justify-between gap-4">
                @csrf
                @method('PUT')
                <label class="flex items-center gap-3 text-sm">
                    <input type="checkbox" name="maintenance_mode" value="1" class="size-4 rounded border-border text-primary focus:ring-ring" @checked($maintenanceMode)>
                    <span>{{ $maintenanceMode ? 'Aktif' : 'Nonaktif' }}</span>
                </label>
                <x-ui.button type="submit" variant="outline">Simpan</x-ui.button>
            </form>
        </x-ui.card>

        @if ($errors->any())
            <x-ui.alert variant="danger">
                <p>Periksa kembali nilai pengaturan:</p>
                <ul class="mt-1 list-disc pl-5">
                    @foreach ($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </x-ui.alert>
        @endif

        <x-ui.card title="Lockout login" description="Atur batas percobaan gagal, durasi kunci, dan lockout berbasis IP.">
            <form method="POST" action="{{ route('admin.settings.lockout') }}" class="space-y-4">
                @csrf
                @method('PUT')
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.input name="max_login_attempts" type="number" label="Percobaan gagal (3–20)" min="3" max="20" :value="$maxLoginAttempts" required :disabled="! $canEdit" />
                    <x-ui.input name="lockout_minutes" type="number" label="Durasi (1–1440 menit)" min="1" max="1440" :value="$lockoutMinutes" required :disabled="! $canEdit" />
                </div>
                <label class="flex items-center gap-3 text-sm">
                    <input type="checkbox" name="lockout_ip_enabled" value="1" class="size-4 rounded border-border text-primary focus:ring-ring"
                        @checked($lockoutIpEnabled) @disabled(! $canEdit)>
                    Aktifkan lockout berdasarkan IP
                </label>
                @if ($canEdit)
                    <x-ui.button type="submit">Simpan lockout</x-ui.button>
                @endif
            </form>
        </x-ui.card>

        <x-ui.card title="Verifikasi 2 langkah (2FA)" description="Pengguna dengan role yang dicentang wajib mengaktifkan 2FA pada login berikutnya. Pengguna lain tetap dapat mengaktifkannya sendiri dari Dashboard.">
            <form method="POST" action="{{ route('admin.settings.two-factor') }}" class="space-y-4">
                @csrf
                @method('PUT')
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach ($roles as $role)
                        <label class="flex items-center gap-3 text-sm">
                            <input type="checkbox" name="roles[]" value="{{ $role->slug }}" class="size-4 rounded border-border text-primary focus:ring-ring"
                                @checked(in_array($role->slug, $twoFactorRoles, true)) @disabled(! $canSecurity)>
                            {{ $role->name }}
                        </label>
                    @endforeach
                </div>
                @if ($canSecurity)
                    <x-ui.button type="submit">Simpan 2FA</x-ui.button>
                @endif
            </form>
        </x-ui.card>

        <x-ui.card title="Captcha login" description="Turnstile aktif pada alur login. Jika layanan tidak terjangkau, login ditolak dengan pesan aman; gunakan captcha:disable untuk keadaan darurat.">
            <form method="POST" action="{{ route('admin.settings.captcha') }}" class="space-y-4">
                @csrf
                @method('PUT')
                <label class="flex items-center gap-3 text-sm">
                    <input type="checkbox" name="captcha_enabled" value="1" class="size-4 rounded border-border text-primary focus:ring-ring"
                        @checked($captchaEnabled) @disabled(! $canEdit)>
                    Captcha wajib bagi login
                </label>
                <x-ui.input name="turnstile_site_key" label="Turnstile site key" :value="$turnstileSiteKey" :disabled="! $canEdit" />
                <div>
                    <label class="label">Turnstile secret key</label>
                    <input name="turnstile_secret_key" type="password" class="input" placeholder="{{ $turnstileSecretConfigured ? 'Tersimpan; isi hanya untuk mengganti' : 'Belum tersimpan' }}" autocomplete="new-password" @disabled(! $canEdit)>
                </div>
                @if ($canEdit)
                    <div class="flex flex-wrap gap-2">
                        <x-ui.button type="submit">Simpan captcha</x-ui.button>
                        <form method="POST" action="{{ route('admin.settings.captcha.test') }}">
                            @csrf
                            <x-ui.button type="submit" variant="outline">Uji koneksi Turnstile</x-ui.button>
                        </form>
                    </div>
                @endif
            </form>
        </x-ui.card>

        <x-ui.card title="Tema" description="Atur warna utama, warna sekunder, radius, dan mode awal tema.">
            <form method="POST" action="{{ route('admin.settings.theme') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.input name="primary" type="color" label="Warna utama" :value="$theme['primary']" required :disabled="! $canEdit" />
                    <x-ui.input name="secondary" type="color" label="Warna sekunder" :value="$theme['secondary']" required :disabled="! $canEdit" />
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.input name="radius" label="Radius (rem)" :value="$theme['radius']" required :disabled="! $canEdit" />
                    <x-ui.select name="mode" label="Mode awal" :options="['light' => 'Terang', 'dark' => 'Gelap', 'system' => 'Sistem']" :value="$theme['mode']" :disabled="! $canEdit" />
                </div>
                @error('primary') <p class="text-sm text-danger">{{ $message }}</p> @enderror
                @error('secondary') <p class="text-sm text-danger">{{ $message }}</p> @enderror
                @error('radius') <p class="text-sm text-danger">{{ $message }}</p> @enderror

                @if ($canEdit)
                    <x-ui.button type="submit">Simpan tema</x-ui.button>
                @endif
            </form>
        </x-ui.card>

        <x-ui.card title="Branding" description="Nama sistem dan logo publik. Logo tidak dienkripsi karena harus tampil tanpa login.">
            <form method="POST" action="{{ route('admin.settings.branding') }}" enctype="multipart/form-data"
                class="space-y-4">
                @csrf
                @method('PUT')

                <x-ui.input name="app_name" label="Nama sistem" :value="$appName" required :disabled="! $canEdit" />

                <div>
                    <p class="label">Logo saat ini</p>

                    <div class="mt-2 flex items-center gap-4">
                        @if ($logoUrl)
                            <img src="{{ $logoUrl }}" alt="Logo {{ $appName }}"
                                class="size-16 rounded-xl border border-border bg-surface object-cover">
                        @else
                            <div class="grid size-16 place-items-center rounded-xl bg-muted text-muted-foreground">
                                <x-heroicon-o-cube class="size-8" />
                            </div>
                        @endif

                        <div class="min-w-0 flex-1">
                            <input type="file" name="logo" accept=".jpg,.jpeg,.png,.webp"
                                class="block w-full text-sm text-muted-foreground file:mr-3 file:rounded-md file:border-0 file:bg-muted file:px-3 file:py-2 file:text-sm file:font-medium file:text-foreground hover:file:bg-border"
                                @disabled(! $canEdit)>
                            <p class="mt-1 text-xs text-muted-foreground">PNG, JPG, atau WEBP. Maksimal 2 MB.</p>
                            @error('logo')
                                <p class="mt-1 text-sm text-danger">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    @if ($logoUrl)
                        <label class="mt-3 flex items-center gap-2 text-sm text-muted-foreground">
                            <input type="checkbox" name="remove_logo" value="1"
                                class="size-4 rounded border-border text-primary focus:ring-ring" @disabled(! $canEdit)>
                            Hapus logo saat menyimpan
                        </label>
                    @endif
                </div>

                @if ($canEdit)
                    <x-ui.button type="submit">Simpan branding</x-ui.button>
                @endif
            </form>
        </x-ui.card>

        <x-ui.card title="Notifikasi email" description="Matikan seluruh email non-transaksional atau hanya untuk modul tertentu.">
            <form method="POST" action="{{ route('admin.settings.notifications') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <label class="flex items-start gap-3 rounded-lg border border-border px-4 py-3 text-sm">
                    <input type="checkbox" name="global" value="1"
                        class="mt-0.5 size-4 rounded border-border text-primary focus:ring-ring"
                        @checked($globalEmailEnabled) @disabled(! $canEdit)>

                    <span>
                        <span class="block font-medium">Aktifkan email untuk seluruh sistem</span>
                        <span class="block text-xs text-muted-foreground">
                            Jika dimatikan, semua modul berhenti mengirim email non-transaksional.
                        </span>
                    </span>
                </label>

                <div class="space-y-2">
                    <p class="text-sm font-medium">Per modul</p>

                    @foreach ($notificationModules as $module)
                        <label class="flex items-start gap-3 rounded-lg border border-border px-4 py-3 text-sm">
                            <input type="checkbox" name="modules[{{ $module['module'] }}]" value="1"
                                class="mt-0.5 size-4 rounded border-border text-primary focus:ring-ring"
                                @checked($module['enabled']) @disabled(! $canEdit)>

                            <span>
                                <span class="block font-medium">{{ $module['label'] }}</span>
                                <span class="block text-xs text-muted-foreground">{{ $module['module'] }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>

                @if ($canEdit)
                    <x-ui.button type="submit">Simpan notifikasi</x-ui.button>
                @endif
            </form>
        </x-ui.card>

        <x-ui.card title="Menu navigasi" description="Atur urutan dan visibilitas menu sidebar.">
            <div class="flex flex-wrap items-center gap-2">
                <x-ui.button variant="outline" :href="route('admin.menus.index')">Kelola menu</x-ui.button>
                <p class="text-sm text-muted-foreground">Menu core selalu tampil dan tidak dapat disembunyikan.</p>
            </div>
        </x-ui.card>

        <x-ui.card title="Sesi aktif" description="Lihat sesi login aktif, browser, IP, dan percobaan gagal.">
            <x-ui.button variant="outline" :href="route('admin.sessions.index')">Lihat sesi</x-ui.button>
        </x-ui.card>
    </div>
</x-layouts.app>
