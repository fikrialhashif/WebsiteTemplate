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

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
            @foreach (['pass' => 'Lulus', 'warning' => 'Peringatan', 'fail' => 'Gagal', 'not_applicable' => 'T/A', 'manual' => 'Manual'] as $key => $label)
                <x-ui.card bodyClass="p-4">
                    <p class="text-xs tracking-wide text-muted-foreground uppercase">{{ $label }}</p>
                    <p class="mt-1 text-2xl font-semibold">{{ $counts[$key] }}</p>
                </x-ui.card>
            @endforeach
        </div>

        <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <x-ui.card title="Hasil otomatis"
                :description="$latest ? 'Terakhir dijalankan '.$latest->created_at->translatedFormat('d M Y H:i:s') : 'Belum pernah dijalankan.'">
                @if (! $latest)
                    <p class="text-sm text-muted-foreground">Jalankan daftar periksa untuk membuat hasil pertama.</p>
                @else
                    <div class="space-y-6">
                        @foreach ($results as $group => $items)
                            <div>
                                <h4 class="text-sm font-semibold">{{ $group }}</h4>
                                <div class="mt-2 divide-y divide-border">
                                    @foreach ($items as $item)
                                        <div class="flex flex-wrap items-start justify-between gap-3 py-3">
                                            <div class="min-w-0">
                                                <p class="text-sm font-medium">{{ $item['label'] }}</p>
                                                <p class="mt-1 text-xs text-muted-foreground">{{ $item['message'] }}</p>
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

                <x-ui.card title="Manual">
                    <div class="space-y-4">
                        @foreach ($manualItems as $item)
                            <form method="POST" action="{{ route('admin.checklist.manual') }}" class="space-y-2">
                                @csrf
                                <input type="hidden" name="key" value="{{ $item['key'] }}">

                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <p class="text-sm font-medium">{{ $item['label'] }}</p>
                                        <p class="mt-1 text-xs text-muted-foreground">{{ $item['description'] }}</p>
                                    </div>
                                    <x-ui.badge :variant="$variant($item['status'])">{{ \App\Support\Label::status($item['status']) }}</x-ui.badge>
                                </div>

                                @if ($item['checked_at'])
                                    <p class="text-xs text-muted-foreground">
                                        {{ $item['checked_by'] ?? 'Pengguna' }} &middot;
                                        {{ $item['checked_at']->translatedFormat('d M Y H:i') }}
                                    </p>
                                @endif

                                @if ($canManage)
                                    <select name="status" class="input">
                                        @foreach (['manual' => 'Belum', 'pass' => 'Lulus', 'fail' => 'Gagal', 'not_applicable' => 'T/A'] as $value => $label)
                                            <option value="{{ $value }}" @selected($item['status'] === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>

                                    <textarea name="note" rows="2" class="input"
                                        placeholder="Catatan (tanpa rahasia)">{{ $item['note'] }}</textarea>

                                    <x-ui.button type="submit" variant="outline" size="sm">Simpan</x-ui.button>
                                @endif
                            </form>
                        @endforeach
                    </div>
                </x-ui.card>
            </div>
        </div>
    </div>
</x-layouts.app>
