<x-layouts.app title="Keamanan akun">
    @php
        $twoFactorOn = (bool) $user->two_factor_confirmed_at;
    @endphp

    <div class="mx-auto max-w-3xl space-y-6">
        <div>
            <h2 class="text-xl font-semibold tracking-tight">Keamanan akun</h2>
            <p class="mt-1 text-sm text-muted-foreground">Kelola kata sandi dan verifikasi 2 langkah untuk akun Anda sendiri.</p>
        </div>

        <div class="card flex items-center gap-4 p-5">
            <span class="grid size-14 shrink-0 place-items-center rounded-full bg-primary text-lg font-semibold text-primary-foreground">
                {{ strtoupper(mb_substr($user->name, 0, 1)) }}
            </span>
            <div class="min-w-0">
                <p class="truncate text-base font-semibold">{{ $user->name }}</p>
                <p class="truncate text-sm text-muted-foreground">{{ $user->email }}</p>
                <div class="mt-1.5 flex flex-wrap items-center gap-2">
                    <x-ui.badge variant="secondary">{{ $user->role?->name ?? 'Tanpa peran' }}</x-ui.badge>
                    <span class="text-xs text-muted-foreground">
                        Masuk terakhir: {{ $user->last_login_at ? $user->last_login_at->translatedFormat('d M Y H:i') : 'belum tercatat' }}
                    </span>
                </div>
            </div>
        </div>

        <x-ui.card title="Kata sandi" description="Ganti kata sandi secara berkala dan jangan pakai ulang dari layanan lain.">
            <x-ui.button variant="outline" :href="route('password.change')">
                <x-heroicon-o-key class="size-4" />
                Ubah kata sandi
            </x-ui.button>
        </x-ui.card>

        <div data-2fa-status="{{ $twoFactorOn ? 'on' : 'off' }}" class="card p-6">
            <div class="flex items-start gap-4">
                <span class="grid size-11 shrink-0 place-items-center rounded-full {{ $twoFactorOn ? 'bg-success/10 text-success' : 'bg-warning/20 text-warning-foreground dark:text-warning' }}">
                    <x-dynamic-component :component="$twoFactorOn ? 'heroicon-o-shield-check' : 'heroicon-o-shield-exclamation'" class="size-6" />
                </span>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h3 class="text-base font-semibold">Verifikasi 2 langkah (2FA)</h3>
                        <x-ui.badge :variant="$twoFactorOn ? 'success' : 'warning'">{{ $twoFactorOn ? 'Aktif' : 'Belum aktif' }}</x-ui.badge>
                    </div>
                    <p class="mt-1 text-sm text-muted-foreground">
                        @if ($twoFactorOn)
                            Aktif sejak {{ $user->two_factor_confirmed_at->translatedFormat('d M Y') }}. Setiap masuk memerlukan kode dari aplikasi autentikator. Konfirmasi kata sandi untuk menonaktifkannya.
                        @else
                            Lindungi akun dengan kode dari aplikasi autentikator, sehingga kata sandi yang bocor saja tidak cukup untuk masuk. Konfirmasi kata sandi untuk memulai.
                        @endif
                    </p>

                    @if ($twoFactorOn)
                        <form method="POST" action="{{ route('two-factor.disable') }}" class="mt-4 max-w-sm space-y-4"
                            data-confirm="Nonaktifkan 2FA? Akun Anda akan kurang terlindungi dan hanya memakai kata sandi.">
                            @csrf
                            <x-ui.input name="password" type="password" label="Kata sandi saat ini" autocomplete="current-password" required />
                            <x-ui.button type="submit" variant="outline">Nonaktifkan 2FA</x-ui.button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('two-factor.enable') }}" class="mt-4 max-w-sm space-y-4">
                            @csrf
                            <x-ui.input name="password" type="password" label="Kata sandi saat ini" autocomplete="current-password" required />
                            <x-ui.button type="submit">Aktifkan 2FA</x-ui.button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
