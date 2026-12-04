@php
    $variant = fn (string $status): string => match ($status) {
        'pass' => 'success',
        'fail' => 'danger',
        'warning' => 'warning',
        'not_applicable' => 'secondary',
        default => 'info',
    };
    $canManage = auth()->user()->can(\App\Enums\Permission::ChecklistManage->value);
@endphp

<x-layouts.app title="Daftar periksa rilis">
    <div class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h2 class="text-xl font-semibold tracking-tight">Daftar periksa rilis</h2>
                <p class="mt-1 max-w-2xl text-sm text-muted-foreground">
                    Daftar periksa dijalankan manual lewat tombol, bukan saat halaman dibuka. Profil lingkungan:
                    <span class="font-medium">{{ $environment }}</span>.
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                @if ($latest)
                    <x-ui.button variant="outline" :href="route('admin.checklist.pdf')">Unduh PDF pengesahan</x-ui.button>
                @endif

                <form method="POST" action="{{ route('admin.checklist.run') }}">
                    @csrf
                    <x-ui.button type="submit">Jalankan daftar periksa</x-ui.button>
                </form>
            </div>
        </div>

        @if ($errors->any())
            <x-ui.alert variant="danger">
                <ul class="list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-ui.alert>
        @endif

        @if (in_array($environment, ['local', 'testing'], true))
            <x-ui.alert variant="info">
                Profil lokal/pengujian bersifat informasional. Detak dan pemeriksaan URL publik tidak dianggap kegagalan final.
            </x-ui.alert>
        @endif

        @php
            $statusColors = ['pass' => 'bg-success', 'warning' => 'bg-warning', 'fail' => 'bg-danger', 'not_applicable' => 'bg-border', 'manual' => 'bg-info'];
            $totalCount = max(1, array_sum($counts));
        @endphp

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
            @foreach (['pass' => 'Lulus', 'warning' => 'Peringatan', 'fail' => 'Gagal', 'not_applicable' => 'T/A', 'manual' => 'Manual'] as $key => $label)
                <x-ui.card bodyClass="p-4">
                    <p class="flex items-center gap-2 text-xs text-muted-foreground">
                        <span class="size-2 rounded-full {{ $statusColors[$key] }}"></span>{{ $label }}
                    </p>
                    <p class="mt-1 text-2xl font-semibold tabular-nums">{{ $counts[$key] }}</p>
                </x-ui.card>
            @endforeach
        </div>

        <div data-checklist-bar class="flex h-2 overflow-hidden rounded-full bg-muted" role="img"
            aria-label="Proporsi hasil: {{ $counts['pass'] }} lulus, {{ $counts['warning'] }} peringatan, {{ $counts['fail'] }} gagal">
            @foreach ($statusColors as $key => $color)
                @if ($counts[$key] > 0)
                    <span class="{{ $color }} transition-[width] duration-500" style="width: {{ round($counts[$key] / $totalCount * 100, 1) }}%"></span>
                @endif
            @endforeach
        </div>

        <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_20rem]" x-data="{ onlyIssues: false }">
            <x-ui.card title="Hasil otomatis"
                :description="$latest ? 'Terakhir dijalankan '.$latest->created_at->translatedFormat('d M Y H:i:s') : 'Belum pernah dijalankan.'">
                @if (! $latest)
                    <p class="text-sm text-muted-foreground">Jalankan daftar periksa untuk membuat hasil pertama.</p>
                @else
                    <div class="mb-4">
                        <x-ui.toggle name="only_issues" label="Hanya yang perlu perhatian" description="Sembunyikan butir yang sudah lulus." x-model="onlyIssues" />
                    </div>

                    <div class="space-y-6">
                        @foreach ($results as $group => $items)
                            @php($issues = collect($items)->whereIn('status', ['fail', 'warning'])->count())
                            <div x-show="! onlyIssues || {{ $issues }} > 0">
                                <h4 class="flex items-center gap-2 text-sm font-semibold">
                                    {{ $group }}
                                    <span class="text-xs font-normal text-muted-foreground">
                                        {{ collect($items)->where('status', 'pass')->count() }}/{{ count($items) }} lulus
                                    </span>
                                </h4>
                                <div class="mt-2 divide-y divide-border">
                                    @foreach ($items as $item)
                                        <div data-status="{{ $item['status'] }}" x-show="! onlyIssues || '{{ $item['status'] }}' !== 'pass'"
                                            class="flex flex-wrap items-start justify-between gap-3 py-3">
                                            <div class="flex min-w-0 gap-3">
                                                <x-dynamic-component :component="match ($item['status']) {
                                                    'pass' => 'heroicon-o-check-circle',
                                                    'fail' => 'heroicon-o-x-circle',
                                                    'warning' => 'heroicon-o-exclamation-triangle',
                                                    default => 'heroicon-o-minus-circle',
                                                }" class="mt-0.5 size-5 shrink-0 {{ match ($item['status']) {
                                                    'pass' => 'text-success',
                                                    'fail' => 'text-danger',
                                                    'warning' => 'text-warning',
                                                    default => 'text-muted-foreground',
                                                } }}" />
                                                <div class="min-w-0">
                                                    <p class="text-sm font-medium">{{ $item['label'] }}</p>
                                                    <p class="mt-1 text-xs text-muted-foreground">{{ $item['message'] }}</p>
                                                </div>
                                            </div>
                                            <x-ui.badge :variant="$variant($item['status'])">{{ \App\Support\Label::status($item['status']) }}</x-ui.badge>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-ui.card>

            <div class="space-y-4">
                <x-ui.card title="Detak sistem">
                    <dl class="space-y-3">
                        @foreach ($heartbeat as $source => $status)
                            <div class="flex items-center justify-between gap-3">
                                <div>
                                    <dt class="text-sm font-medium">{{ ucfirst($source) }}</dt>
                                    <dd class="text-xs text-muted-foreground">
                                        {{ $status['last_seen']?->diffForHumans() ?? 'Belum ada' }}
                                    </dd>
                                </div>
                                <x-ui.badge :variant="$status['fresh'] ? 'success' : 'warning'">
                                    {{ \App\Support\Label::status($status['fresh'] ? 'fresh' : 'stale') }}
                                </x-ui.badge>
                            </div>
                        @endforeach
                    </dl>
                </x-ui.card>

                @php($manualDone = collect($manualItems)->where('status', 'pass')->count())
                <x-ui.card title="Manual" :description="$manualDone.' dari '.count($manualItems).' item manual selesai'">
                    <div class="mb-4 h-1.5 overflow-hidden rounded-full bg-muted" aria-hidden="true">
                        <span class="block h-full rounded-full bg-success transition-[width] duration-500" style="width: {{ count($manualItems) ? round($manualDone / count($manualItems) * 100) : 0 }}%"></span>
                    </div>

                    <div class="divide-y divide-border">
                        @foreach ($manualItems as $item)
                            <form method="POST" action="{{ route('admin.checklist.manual') }}" class="space-y-2 py-3 first:pt-0 last:pb-0"
                                x-data="{ open: false }">
                                @csrf
                                <input type="hidden" name="key" value="{{ $item['key'] }}">

                                <div class="flex items-start gap-3">
                                    <input type="checkbox" id="check-{{ $item['key'] }}" data-manual-check="{{ $item['key'] }}"
                                        class="mt-0.5 size-5 shrink-0 cursor-pointer rounded border-border text-success focus:ring-ring disabled:cursor-not-allowed disabled:opacity-60"
                                        @checked($item['status'] === 'pass') @disabled(! $canManage)
                                        @change="$refs.status.value = $el.checked ? 'pass' : 'manual'; $el.form.requestSubmit()">
                                    <div class="min-w-0 flex-1">
                                        <label for="check-{{ $item['key'] }}" class="cursor-pointer text-sm font-medium {{ $item['status'] === 'pass' ? 'text-muted-foreground line-through' : '' }}">{{ $item['label'] }}</label>
                                        <p class="mt-1 text-xs text-muted-foreground">{{ $item['description'] }}</p>
                                        @if ($item['checked_at'])
                                            <p class="mt-1 text-xs text-muted-foreground">
                                                {{ $item['checked_by'] ?? 'Pengguna' }} &middot;
                                                {{ $item['checked_at']->translatedFormat('d M Y H:i') }}
                                            </p>
                                        @endif
                                        @if ($item['note'])
                                            <p class="mt-1 rounded bg-muted px-2 py-1 text-xs text-muted-foreground">{{ $item['note'] }}</p>
                                        @endif
                                    </div>
                                    <x-ui.badge :variant="$variant($item['status'])">{{ \App\Support\Label::status($item['status']) }}</x-ui.badge>
                                </div>

                                @if ($canManage)
                                    <button type="button" @click="open = ! open" :aria-expanded="open"
                                        class="ml-8 inline-flex items-center gap-1 text-xs text-primary hover:underline">
                                        <x-heroicon-o-chevron-right class="size-3 transition-transform" ::class="open ? 'rotate-90' : ''" />
                                        Catatan dan status lain
                                    </button>

                                    <div x-show="open" x-cloak x-transition.opacity class="ml-8 space-y-2">
                                        <select name="status" x-ref="status" class="input">
                                            @foreach (['manual' => 'Belum', 'pass' => 'Lulus', 'fail' => 'Gagal', 'not_applicable' => 'T/A'] as $value => $label)
                                                <option value="{{ $value }}" @selected($item['status'] === $value)>{{ $label }}</option>
                                            @endforeach
                                        </select>

                                        <textarea name="note" rows="2" class="input"
                                            placeholder="Catatan (tanpa rahasia)">{{ $item['note'] }}</textarea>

                                        <x-ui.button type="submit" variant="outline" size="sm">Simpan</x-ui.button>
                                    </div>
                                @endif
                            </form>
                        @endforeach
                    </div>
                </x-ui.card>
            </div>
        </div>
    </div>
</x-layouts.app>
