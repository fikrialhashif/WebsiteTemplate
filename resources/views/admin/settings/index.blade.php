<x-layouts.app title="Pengaturan umum">
    @php
        $canEdit = auth()->user()->can(\App\Enums\Permission::SettingsUpdate->value);
    @endphp

    <div class="mx-auto max-w-3xl space-y-6">
        <div>
            <h2 class="text-xl font-semibold tracking-tight">Pengaturan umum</h2>
            <p class="mt-1 text-sm text-muted-foreground">Nama sistem dan logo yang tampil di sidebar, halaman masuk, dan judul halaman.</p>
        </div>

        @include('admin.settings._errors')

        <x-ui.card title="Identitas sistem" description="Nama sistem, logo, dan favicon publik. Gambar tidak dienkripsi karena harus tampil tanpa masuk.">
            <form method="POST" action="{{ route('admin.settings.branding') }}" enctype="multipart/form-data"
                class="space-y-4">
                @csrf
                @method('PUT')

                <x-ui.input name="app_name" label="Nama sistem" :value="$appName" required :disabled="! $canEdit" />

                <div>
                    <p class="label">Logo saat ini</p>

                    <div class="mt-2 flex items-center gap-4">
                        @if ($logoUrl)
                            <img src="{{ $logoUrl }}" alt="Logo {{ $appName }}"
                                class="size-16 rounded-xl border border-border bg-surface object-cover">
                        @else
                            <div class="grid size-16 place-items-center rounded-xl bg-muted text-muted-foreground">
                                <x-heroicon-o-cube class="size-8" />
                            </div>
                        @endif

                        <div class="min-w-0 flex-1">
                            <input type="file" name="logo" accept=".jpg,.jpeg,.png,.webp"
                                class="block w-full text-sm text-muted-foreground file:mr-3 file:rounded-md file:border-0 file:bg-muted file:px-3 file:py-2 file:text-sm file:font-medium file:text-foreground hover:file:bg-border"
                                @disabled(! $canEdit)>
                            <p class="mt-1 text-xs text-muted-foreground">PNG, JPG, atau WEBP. Maksimal 2 MB.</p>
                            @error('logo')
                                <p class="mt-1 text-sm text-danger">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    @if ($logoUrl)
                        <label class="mt-3 flex items-center gap-2 text-sm text-muted-foreground">
                            <input type="checkbox" name="remove_logo" value="1"
                                class="size-4 rounded border-border text-primary focus:ring-ring" @disabled(! $canEdit)>
                            Hapus logo saat menyimpan
                        </label>
                    @endif
                </div>

                <div>
                    <p class="label">Favicon (ikon tab peramban)</p>

                    <div class="mt-2 flex items-center gap-4">
                        <img src="{{ $faviconUrl ?? asset('pwa/icon-192.png') }}" alt="Favicon"
                            class="size-10 rounded-lg border border-border bg-surface object-cover">

                        <div class="min-w-0 flex-1">
                            <input type="file" name="favicon" accept=".jpg,.jpeg,.png,.webp"
                                class="block w-full text-sm text-muted-foreground file:mr-3 file:rounded-md file:border-0 file:bg-muted file:px-3 file:py-2 file:text-sm file:font-medium file:text-foreground hover:file:bg-border"
                                @disabled(! $canEdit)>
                            <p class="mt-1 text-xs text-muted-foreground">Gambar persegi PNG, JPG, atau WEBP, maksimal 512 KB. Dipangkas otomatis menjadi 128×128 px. Perubahan mungkin baru terlihat setelah peramban dimuat ulang.</p>
                            @error('favicon')
                                <p class="mt-1 text-sm text-danger">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    @if ($faviconUrl)
                        <label class="mt-3 flex items-center gap-2 text-sm text-muted-foreground">
                            <input type="checkbox" name="remove_favicon" value="1"
                                class="size-4 rounded border-border text-primary focus:ring-ring" @disabled(! $canEdit)>
                            Kembalikan ke favicon bawaan saat menyimpan
                        </label>
                    @endif
                </div>

                @if ($canEdit)
                    <x-ui.button type="submit">Simpan identitas sistem</x-ui.button>
                @endif
            </form>
        </x-ui.card>
    </div>
</x-layouts.app>
