<x-layouts.app title="Dashboard">
    <div class="space-y-6">
        <div>
            <h2 class="text-xl font-semibold tracking-tight">Selamat datang, {{ auth()->user()->name }}</h2>
            <p class="mt-1 text-sm text-muted-foreground">
                Autentikasi dan RBAC sudah aktif. Gunakan menu sesuai permission akun Anda.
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

        @php
            $stats = [
                ['label' => 'Pengguna', 'value' => '—', 'icon' => 'heroicon-o-users', 'hint' => 'Fase 2'],
                ['label' => 'Role', 'value' => '—', 'icon' => 'heroicon-o-shield-check', 'hint' => 'Fase 2'],
                ['label' => 'Activity log', 'value' => '—', 'icon' => 'heroicon-o-document-text', 'hint' => 'Fase 2'],
                ['label' => 'Backup', 'value' => '—', 'icon' => 'heroicon-o-circle-stack', 'hint' => 'Fase 6'],
            ];
        @endphp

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

        <div class="grid gap-6 xl:grid-cols-3">
            <div class="xl:col-span-2">
                <x-ui.card title="Statistik contoh" description="ApexCharts dimuat dinamis oleh komponen x-ui.chart.">
                    @php
                        $chartOptions = [
                            'chart' => ['type' => 'area', 'height' => 260, 'toolbar' => ['show' => false]],
                            'series' => [['name' => 'Kunjungan', 'data' => [12, 18, 15, 24, 30, 26, 38]]],
                            'xaxis' => ['categories' => ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min']],
                            'dataLabels' => ['enabled' => false],
                            'stroke' => ['curve' => 'smooth', 'width' => 2],
                            'fill' => ['type' => 'gradient', 'gradient' => ['opacityFrom' => 0.25, 'opacityTo' => 0]],
                        ];
                    @endphp

                    <x-ui.chart :options="$chartOptions" :height="260" />
                </x-ui.card>
            </div>

            <x-ui.card title="Fondasi Fase 1">
                <ul class="space-y-3 text-sm">
                    @foreach ([
                        'Design token & dark mode',
                        'Komponen UI reusable',
                        'Layout admin responsif',
                        'Library JS terpasang',
                        'Anti-flash theme',
                        'Tes per fase',
                    ] as $item)
                        <li class="flex items-start gap-2">
                            <x-heroicon-o-check-circle class="mt-0.5 size-4 shrink-0 text-success" />
                            <span>{{ $item }}</span>
                        </li>
                    @endforeach
                </ul>
            </x-ui.card>
        </div>

        @if (auth()->user()->two_factor_confirmed_at)
            <x-ui.card title="Keamanan akun" description="2FA aktif. Konfirmasi password untuk menonaktifkan.">
                <form method="POST" action="{{ route('two-factor.disable') }}" class="space-y-4">
                    @csrf
                    <x-ui.input name="password" type="password" label="Password saat ini" autocomplete="current-password" required />
                    <x-ui.button type="submit" variant="outline">Nonaktifkan 2FA</x-ui.button>
                </form>
            </x-ui.card>
        @endif

        <x-ui.card title="Komponen" description="Gunakan halaman styleguide sebagai acuan komponen dan token desain.">
            <div class="flex flex-wrap gap-2">
                <x-ui.button :href="route('styleguide')">Buka styleguide</x-ui.button>
                <x-ui.button variant="outline" :href="route('styleguide')">Lihat komponen</x-ui.button>
            </div>
        </x-ui.card>
    </div>
</x-layouts.app>
