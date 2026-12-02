<x-layouts.app title="Beranda">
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
                    <span>Belum ada cadangan berhasil dalam {{ $backupStaleDays }} hari terakhir.</span>
                    <a href="{{ route('admin.backups.index') }}" class="font-medium underline underline-offset-4">
                        Kelola cadangan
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
    </div>
</x-layouts.app>
