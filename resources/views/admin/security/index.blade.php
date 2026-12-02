<x-layouts.app title="Autentikasi">
    @php
        $canSecurity = auth()->user()->can(\App\Enums\Permission::SecurityUpdate->value);
    @endphp

    <div class="mx-auto max-w-3xl space-y-6">
        <div>
            <h2 class="text-xl font-semibold tracking-tight">Autentikasi</h2>
            <p class="mt-1 text-sm text-muted-foreground">Verifikasi 2 langkah, captcha, dan pembatasan percobaan masuk.</p>
        </div>

        @include('admin.settings._errors')

        <x-ui.card title="Verifikasi 2 langkah (2FA)" description="Pengguna dengan peran yang dicentang wajib mengaktifkan 2FA saat masuk berikutnya. Pengguna lain tetap dapat mengaktifkannya sendiri lewat menu akun (Keamanan akun).">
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

        <x-ui.card title="Captcha saat masuk" description="Captcha gambar lokal (tanpa layanan luar) tampil di formulir masuk dan diperiksa sebelum kata sandi. Gunakan perintah captcha:disable untuk keadaan darurat.">
            <form method="POST" action="{{ route('admin.settings.captcha') }}" class="space-y-4">
                @csrf
                @method('PUT')
                <label class="flex items-center gap-3 text-sm">
                    <input type="checkbox" name="captcha_enabled" value="1" class="size-4 rounded border-border text-primary focus:ring-ring"
                        @checked($captchaEnabled) @disabled(! $canSecurity)>
                    Captcha wajib saat masuk
                </label>
                @if ($canSecurity)
                    <x-ui.button type="submit">Simpan captcha</x-ui.button>
                @endif
            </form>
        </x-ui.card>

        <x-ui.card title="Penguncian akun saat gagal masuk" description="Atur batas percobaan gagal, durasi kunci, dan penguncian akun berbasis IP.">
            <form method="POST" action="{{ route('admin.settings.lockout') }}" class="space-y-4">
                @csrf
                @method('PUT')
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.input name="max_login_attempts" type="number" label="Percobaan gagal (3–20)" min="3" max="20" :value="$maxLoginAttempts" required :disabled="! $canSecurity" />
                    <x-ui.input name="lockout_minutes" type="number" label="Durasi (1–1440 menit)" min="1" max="1440" :value="$lockoutMinutes" required :disabled="! $canSecurity" />
                </div>
                <label class="flex items-center gap-3 text-sm">
                    <input type="checkbox" name="lockout_ip_enabled" value="1" class="size-4 rounded border-border text-primary focus:ring-ring"
                        @checked($lockoutIpEnabled) @disabled(! $canSecurity)>
                    Aktifkan penguncian akun berdasarkan IP
                </label>
                @if ($canSecurity)
                    <x-ui.button type="submit">Simpan penguncian akun</x-ui.button>
                @endif
            </form>
        </x-ui.card>
    </div>
</x-layouts.app>
