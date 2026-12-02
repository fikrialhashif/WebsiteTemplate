<x-layouts.app title="Keamanan akun">
    <div class="mx-auto max-w-3xl space-y-6">
        <div>
            <h2 class="text-xl font-semibold tracking-tight">Keamanan akun</h2>
            <p class="mt-1 text-sm text-muted-foreground">Kelola kata sandi dan verifikasi 2 langkah untuk akun Anda sendiri.</p>
        </div>

        <x-ui.card title="Kata sandi" description="Ganti kata sandi secara berkala dan jangan pakai ulang dari layanan lain.">
            <x-ui.button variant="outline" :href="route('password.change')">Ubah kata sandi</x-ui.button>
        </x-ui.card>

        @if ($user->two_factor_confirmed_at)
            <x-ui.card title="Verifikasi 2 langkah (2FA)" description="2FA aktif sejak {{ $user->two_factor_confirmed_at->translatedFormat('d M Y') }}. Konfirmasi kata sandi untuk menonaktifkannya.">
                <form method="POST" action="{{ route('two-factor.disable') }}" class="space-y-4">
                    @csrf
                    <x-ui.input name="password" type="password" label="Kata sandi saat ini" autocomplete="current-password" required />
                    <x-ui.button type="submit" variant="outline">Nonaktifkan 2FA</x-ui.button>
                </form>
            </x-ui.card>
        @else
            <x-ui.card title="Verifikasi 2 langkah (2FA)" description="Lindungi akun dengan kode dari aplikasi autentikator. Konfirmasi kata sandi untuk memulai.">
                <form method="POST" action="{{ route('two-factor.enable') }}" class="space-y-4">
                    @csrf
                    <x-ui.input name="password" type="password" label="Kata sandi saat ini" autocomplete="current-password" required />
                    <x-ui.button type="submit">Aktifkan 2FA</x-ui.button>
                </form>
            </x-ui.card>
        @endif
    </div>
</x-layouts.app>
