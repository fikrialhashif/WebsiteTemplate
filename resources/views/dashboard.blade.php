<x-layouts.app title="Dashboard">
    <div class="space-y-6">
        <div>
            <h2 class="text-xl font-semibold tracking-tight">Selamat datang, {{ auth()->user()->name }}</h2>
            <p class="mt-1 text-sm text-muted-foreground">
                {{ __('Gunakan menu di samping sesuai hak akses akun Anda.') }}
            </p>
        </div>

        @if ($backupStale)
            <x-ui.alert variant="warning">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <span>Belum ada backup sukses dalam {{ $backupStaleDays }} hari terakhir.</span>
                    <a href="{{ route('admin.backups.index') }}" class="font-medium underline underline-offset-4">
                        Kelola backup
                    </a>
                </div>
            </x-ui.alert>
        @endif

        @if ($stats)
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($stats as $stat)
                <div class="card p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-sm text-muted-foreground">{{ $stat['label'] }}</p>
                            <p class="mt-2 text-2xl font-semibold tracking-tight">{{ $stat['value'] }}</p>
                        </div>

                        <div class="grid size-10 place-items-center rounded-lg bg-primary/10 text-primary">
                            <x-dynamic-component :component="$stat['icon']" class="size-5" />
                        </div>
                    </div>

                    <p class="mt-4 text-xs text-muted-foreground">{{ $stat['hint'] }}</p>
                </div>
            @endforeach
        </div>
        @endif

        @if (auth()->user()->two_factor_confirmed_at)
            <x-ui.card title="Keamanan akun" description="2FA aktif. Konfirmasi password untuk menonaktifkan.">
                <form method="POST" action="{{ route('two-factor.disable') }}" class="space-y-4">
                    @csrf
                    <x-ui.input name="password" type="password" label="Password saat ini" autocomplete="current-password" required />
                    <x-ui.button type="submit" variant="outline">Nonaktifkan 2FA</x-ui.button>
                </form>
            </x-ui.card>
        @else
            <x-ui.card title="Keamanan akun" description="Lindungi akun dengan verifikasi 2 langkah (aplikasi authenticator). Konfirmasi password untuk memulai.">
                <form method="POST" action="{{ route('two-factor.enable') }}" class="space-y-4">
                    @csrf
                    <x-ui.input name="password" type="password" label="Password saat ini" autocomplete="current-password" required />
                    <x-ui.button type="submit">Aktifkan 2FA</x-ui.button>
                </form>
            </x-ui.card>
        @endif
    </div>
</x-layouts.app>
