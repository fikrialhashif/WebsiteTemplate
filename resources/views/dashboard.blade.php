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
                <div class="card card-interactive p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-sm text-muted-foreground">{{ $stat['label'] }}</p>
                            <p class="mt-2 text-2xl font-semibold tracking-tight tabular-nums" @if (is_int($stat['value'])) data-count="{{ $stat['value'] }}" @endif>{{ $stat['value'] }}</p>
                        </div>

                        <div class="grid size-10 place-items-center rounded-lg {{ $loop->even ? 'bg-secondary/15 text-secondary-foreground dark:text-secondary' : 'bg-primary/10 text-primary' }}">
                            <x-dynamic-component :component="$stat['icon']" class="size-5" />
                        </div>
                    </div>

                    <p class="mt-4 text-xs text-muted-foreground">{{ $stat['hint'] }}</p>
                </div>
            @endforeach
        </div>
        @endif

        @if ($charts)
            <div class="grid gap-6 lg:grid-cols-3">
                @foreach ($charts as $chart)
                    <x-ui.card :title="$chart['title']" :description="$chart['description']" class="min-w-0 {{ $chart['span'] }}">
                        @if (! empty($chart['empty']))
                            <p class="py-10 text-center text-sm text-muted-foreground">{{ $chart['empty'] }}</p>
                        @else
                            <x-ui.chart :options="$chart['options']" :height="260" />
                        @endif
                    </x-ui.card>
                @endforeach
            </div>
        @endif
    </div>
</x-layouts.app>
