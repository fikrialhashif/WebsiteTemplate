<x-layouts.app title="Editor .env">
    <div class="mx-auto max-w-3xl space-y-6">
        <div>
            <h2 class="text-xl font-semibold tracking-tight">Editor .env</h2>
            <p class="mt-1 text-sm text-muted-foreground">
                Ubah konfigurasi seperti basis data dan SMTP dari dalam sistem, dengan cadangan terenkripsi dan pembatalan otomatis bila perubahan tidak dikonfirmasi.
            </p>
        </div>

        <x-ui.alert variant="warning">Editor .env belum diaktifkan di lingkungan ini.</x-ui.alert>

        <x-ui.card title="Cara mengaktifkan" description="Fitur ini menulis ke berkas .env yang sebenarnya, jadi dinyalakan secara sengaja oleh pengelola server.">
            <ol class="list-decimal space-y-3 pl-5 text-sm">
                <li>
                    Tambahkan baris berikut di berkas <code>.env</code> pada server:
                    <pre class="mt-2 overflow-x-auto rounded-lg border border-border bg-muted px-4 py-3 text-xs">ENV_EDITOR_ENABLED=true</pre>
                </li>
                <li>
                    Bila konfigurasi di-cache, jalankan <code>php artisan config:clear</code>, lalu muat ulang halaman ini.
                </li>
                <li>
                    Buat kunci cadangan <code>.env</code> dengan perintah <code>php artisan env-key:generate</code> (sekali per lingkungan).
                </li>
                <li>
                    Pastikan berkas <code>.env</code> dan direktorinya dapat ditulis oleh proses web.
                </li>
            </ol>
        </x-ui.card>

        <x-ui.card title="Cara kerjanya setelah aktif">
            <ul class="list-disc space-y-2 pl-5 text-sm text-muted-foreground">
                <li>Perubahan divalidasi, koneksi basis data dan SMTP diuji lebih dulu, dan cadangan terenkripsi dibuat sebelum menulis.</li>
                <li>Perubahan berstatus tertunda selama 10 menit dan harus dikonfirmasi. Tanpa konfirmasi, sistem membatalkannya otomatis.</li>
                <li>Kunci yang memengaruhi aplikasi (APP_KEY, APP_ENV, SESSION_DRIVER, QUEUE_CONNECTION, dan sejenisnya) dikunci dan tidak bisa diubah.</li>
                <li>Di production, konfirmasi, pembatalan, dan pemulihan mewajibkan akun dengan 2FA aktif.</li>
            </ul>
        </x-ui.card>
    </div>
</x-layouts.app>
