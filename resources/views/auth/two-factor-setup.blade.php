<x-layouts.guest title="Pasang 2FA">
    <x-ui.card title="Pasang aplikasi autentikator" description="Tiga langkah: pindai kode QR, simpan kode pemulihan, lalu masukkan kode untuk memverifikasi.">
        <div class="space-y-6" x-data="{
                copied: false,
                codes: @js($codes),
                copy() { navigator.clipboard.writeText(this.codes.join('\n')).then(() => { this.copied = true; setTimeout(() => this.copied = false, 1800) }) },
                download() {
                    const url = URL.createObjectURL(new Blob([this.codes.join('\n') + '\n'], { type: 'text/plain' }));
                    const link = Object.assign(document.createElement('a'), { href: url, download: 'kode-pemulihan.txt' });
                    link.click();
                    URL.revokeObjectURL(url);
                },
            }">
            <section>
                <p class="flex items-center gap-2 text-sm font-medium"><span class="grid size-5 place-items-center rounded-full bg-primary text-xs text-primary-foreground">1</span>Pindai kode QR</p>
                <p class="mt-1 text-xs text-muted-foreground">Buka aplikasi autentikator (Google Authenticator, Authy, dll.) lalu pindai gambar ini.</p>
                <div class="mt-3 inline-block rounded-xl border border-border p-3" style="background: #fff">{!! $inline !!}</div>
            </section>

            <section>
                <p class="flex items-center gap-2 text-sm font-medium"><span class="grid size-5 place-items-center rounded-full bg-primary text-xs text-primary-foreground">2</span>Simpan kode pemulihan</p>
                <p class="mt-1 text-xs text-muted-foreground">Kode ini hanya tampil sekali dan dipakai bila Anda kehilangan ponsel. Tiap kode berlaku satu kali.</p>
                <div class="mt-3 grid grid-cols-2 gap-2 rounded-lg border border-border bg-muted/50 p-3">
                    @foreach ($codes as $code)
                        <code class="font-mono text-sm tabular-nums">{{ $code }}</code>
                    @endforeach
                </div>
                <div class="mt-2 flex flex-wrap gap-2">
                    <button type="button" class="btn btn-outline btn-sm" @click="copy()">
                        <x-heroicon-o-clipboard class="size-4" x-show="! copied" />
                        <x-heroicon-o-check class="size-4 text-success" x-show="copied" x-cloak />
                        <span x-text="copied ? 'Tersalin' : 'Salin kode'">Salin kode</span>
                    </button>
                    <button type="button" class="btn btn-outline btn-sm" @click="download()">
                        <x-heroicon-o-arrow-down-tray class="size-4" />
                        Unduh .txt
                    </button>
                </div>
            </section>

            <form method="POST" action="{{ route('two-factor.verify') }}" class="space-y-4">
                @csrf
                <p class="flex items-center gap-2 text-sm font-medium"><span class="grid size-5 place-items-center rounded-full bg-primary text-xs text-primary-foreground">3</span>Masukkan kode 6 digit</p>
                <x-ui.input name="code" label="Kode verifikasi" autocomplete="one-time-code" inputmode="numeric" maxlength="6" pattern="[0-9]*"
                    placeholder="000000" class="text-center font-mono text-lg tracking-[0.4em]" required autofocus />
                <x-ui.button type="submit" class="w-full">Aktifkan 2FA</x-ui.button>
            </form>
        </div>
    </x-ui.card>
</x-layouts.guest>
