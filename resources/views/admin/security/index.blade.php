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
            <form method="POST" action="{{ route('admin.settings.two-factor') }}" class="space-y-4" data-track>
                @csrf
                @method('PUT')
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach ($roles as $role)
                        <label class="flex cursor-pointer items-center gap-3 rounded-lg border border-border px-4 py-3 text-sm transition-colors hover:bg-muted has-[:checked]:border-primary/50 has-[:checked]:bg-primary/5 has-[:disabled]:cursor-not-allowed has-[:disabled]:opacity-60">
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
            <form method="POST" action="{{ route('admin.settings.captcha') }}" class="space-y-4" data-track>
                @csrf
                @method('PUT')
                <x-ui.toggle name="captcha_enabled" label="Captcha wajib saat masuk" description="Mematikannya mempermudah serangan tebak kata sandi otomatis."
                    :checked="$captchaEnabled" :disabled="! $canSecurity" />
                @if ($canSecurity)
                    <x-ui.button type="submit">Simpan captcha</x-ui.button>
                @endif
            </form>
        </x-ui.card>

        <x-ui.card title="Penguncian akun saat gagal masuk" description="Atur batas percobaan gagal, durasi kunci, dan penguncian akun berbasis IP.">
            <form method="POST" action="{{ route('admin.settings.lockout') }}" class="space-y-4" data-track
                x-data="{ attempts: {{ (int) $maxLoginAttempts }}, minutes: {{ (int) $lockoutMinutes }} }">
                @csrf
                @method('PUT')
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.input name="max_login_attempts" x-model.number="attempts" type="number" label="Percobaan gagal (3–20)" min="3" max="20" :value="$maxLoginAttempts" required :disabled="! $canSecurity" />
                    <x-ui.input name="lockout_minutes" x-model.number="minutes" type="number" label="Durasi (1–1440 menit)" min="1" max="1440" :value="$lockoutMinutes" required :disabled="! $canSecurity" />
                </div>
                <x-ui.toggle name="lockout_ip_enabled" label="Penguncian berdasarkan IP" description="Alamat IP yang terlalu sering gagal ikut dikunci."
                    :checked="$lockoutIpEnabled" :disabled="! $canSecurity" />

                <p class="rounded-lg bg-muted px-4 py-3 text-sm text-muted-foreground">
                    Akun dikunci selama <strong class="text-foreground" x-text="minutes + ' menit'">{{ $lockoutMinutes }} menit</strong>
                    setelah <strong class="text-foreground" x-text="attempts + ' kali'">{{ $maxLoginAttempts }} kali</strong> gagal masuk.
                </p>
                @if ($canSecurity)
                    <x-ui.button type="submit">Simpan penguncian akun</x-ui.button>
                @endif
            </form>
        </x-ui.card>
    </div>
</x-layouts.app>
