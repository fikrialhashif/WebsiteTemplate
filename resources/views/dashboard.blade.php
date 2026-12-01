<x-layouts.app title="Dashboard">
    <div class="space-y-6">
        <div>
            <h2 class="text-xl font-semibold tracking-tight">Selamat datang</h2>
            <p class="mt-1 text-sm text-muted-foreground">
                Fondasi template sudah siap. Fase berikutnya menambahkan autentikasi, RBAC, dan modul sistem.
            </p>
        </div>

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
                <x-ui.card title="Statistik contoh" description="ApexCharts sudah terpasang dan siap dipakai modul berikutnya.">
                    <div class="h-64" x-data x-init="new window.ApexCharts($el, {
                        chart: {
                            type: 'area',
                            height: 260,
                            toolbar: { show: false },
                            fontFamily: 'inherit',
                            theme: { mode: document.documentElement.classList.contains('dark') ? 'dark' : 'light' },
                        },
                        series: [{ name: 'Kunjungan', data: [12, 18, 15, 24, 30, 26, 38] }],
                        xaxis: { categories: ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] },
                        colors: ['#0f766e'],
                        dataLabels: { enabled: false },
                        stroke: { curve: 'smooth', width: 2 },
                        fill: { type: 'gradient', gradient: { opacityFrom: 0.25, opacityTo: 0 } },
                        grid: { borderColor: 'rgba(148, 163, 184, 0.2)' },
                    }).render()"></div>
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

        <x-ui.card title="Komponen" description="Gunakan halaman styleguide sebagai acuan komponen dan token desain.">
            <div class="flex flex-wrap gap-2">
                <x-ui.button :href="route('styleguide')">Buka styleguide</x-ui.button>
                <x-ui.button variant="outline" :href="route('styleguide')">Lihat komponen</x-ui.button>
            </div>
        </x-ui.card>
    </div>
</x-layouts.app>
