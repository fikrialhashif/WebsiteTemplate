<x-layouts.app title="Status cadangan">
    @if ($backup->status === 'pending')
        <script>
            setTimeout(() => window.location.reload(), 5000);
        </script>
    @endif

    <div class="mx-auto max-w-4xl space-y-6">
        <div>
            <a href="{{ route('admin.backups.index') }}" class="text-sm text-muted-foreground underline-offset-4 hover:underline">
                Kembali ke daftar cadangan
            </a>

            <div class="mt-3 flex flex-wrap items-start justify-between gap-4">
                <div class="min-w-0">
                    <h2 class="font-mono text-lg font-semibold break-all">{{ $backup->filename }}</h2>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Dibuat {{ $backup->created_at?->translatedFormat('d M Y H:i') ?? '—' }} oleh {{ $backup->creator?->name ?? 'Sistem' }}
                    </p>
                </div>

                @php
                    $variant = match ($backup->status) {
                        'success' => 'success',
                        'failed' => 'danger',
                        default => 'warning',
                    };
                @endphp
                <x-ui.badge :variant="$variant">{{ \App\Support\Label::status($backup->status) }}</x-ui.badge>
            </div>
        </div>

        @if ($backup->status !== 'success')
            @error('backup')
                <x-ui.alert variant="danger">{{ $message }}</x-ui.alert>
            @enderror
        @endif

        @if ($backup->status === 'pending')
            <x-ui.alert variant="info">
                Cadangan sedang diproses. Halaman ini memuat ulang otomatis sampai status berubah.
            </x-ui.alert>

            @if (auth()->user()->can(\App\Enums\Permission::BackupsManage->value))
                <x-ui.card title="Tertahan terlalu lama?"
                    description="Jika queue worker tidak berjalan, cadangan menunggu terus di antrean. Anda bisa menjalankannya sekarang tanpa antrean.">
                    <form method="POST" action="{{ route('admin.backups.run', $backup) }}">
                        @csrf
                        <x-ui.button type="submit" variant="secondary">Jalankan sekarang</x-ui.button>
                    </form>
                </x-ui.card>
            @endif
        @endif

        @if ($backup->status === 'failed')
            <x-ui.alert variant="danger">
                {{ $backup->error ?? 'Backup gagal tanpa pesan kesalahan.' }}
            </x-ui.alert>
        @endif

        <x-ui.card title="Rincian cadangan">
            <dl class="grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-muted-foreground">Jenis</dt>
                    <dd class="mt-1 font-medium">{{ $backup->trigger_type }}</dd>
                </div>
                <div>
                    <dt class="text-muted-foreground">Metode dump</dt>
                    <dd class="mt-1 font-medium">{{ $backup->method ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-muted-foreground">Basis data</dt>
                    <dd class="mt-1 font-medium">{{ $backup->database_name ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-muted-foreground">Ukuran</dt>
                    <dd class="mt-1 font-medium">{{ $backup->size > 0 ? \App\Support\Format::bytes($backup->size) : '—' }}</dd>
                </div>
                <div>
                    <dt class="text-muted-foreground">Versi basis data</dt>
                    <dd class="mt-1 font-medium">{{ $backup->database_version ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-muted-foreground">Migrasi terakhir</dt>
                    <dd class="mt-1 font-mono text-xs break-all">{{ $backup->migration_version ?? '—' }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-muted-foreground">Checksum arsip</dt>
                    <dd class="mt-1 font-mono text-xs break-all">{{ $backup->checksum ?? '—' }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-muted-foreground">HMAC isi</dt>
                    <dd class="mt-1 font-mono text-xs break-all">{{ $backup->content_hmac ?? '—' }}</dd>
                </div>
            </dl>
        </x-ui.card>

        @if ($backup->status === 'success' && auth()->user()->can(\App\Enums\Permission::BackupsDownload->value))
            <x-ui.card title="Unduh cadangan (.sql)" description="Berkas di server tetap terenkripsi; unduhan berupa berkas .sql biasa yang bisa langsung diimpor. Isinya seluruh data (termasuk hash kata sandi), jadi simpan dengan aman. Masukkan kata sandi akun untuk mengunduh.">
                @error('backup')
                    <x-ui.alert variant="danger" class="mb-4">{{ $message }}</x-ui.alert>
                @enderror

                <form method="POST" action="{{ route('admin.backups.download', $backup) }}" class="space-y-4">
                    @csrf
                    <x-ui.input name="password" type="password" label="Kata sandi saat ini" autocomplete="current-password" required />
                    <x-ui.button type="submit" variant="outline">
                        <x-heroicon-o-arrow-down-tray class="size-4" />
                        Unduh .sql
                    </x-ui.button>
                </form>
            </x-ui.card>
        @endif

        <x-ui.card title="Pemulihan" description="Pemulihan hanya tersedia melalui CLI.">
            <p class="text-sm text-muted-foreground">
                Jalankan <code class="rounded bg-muted px-1.5 py-0.5 font-mono text-xs">php artisan db:restore {{ $backup->filename }}</code>
                dari server. Sistem membuat cadangan pra-pemulihan sebelum menimpa basis data.
            </p>
        </x-ui.card>
    </div>
</x-layouts.app>
