<x-layouts.guest title="Verifikasi keamanan">
    <x-ui.card>
        <h1 class="text-xl font-semibold tracking-tight">Verifikasi keamanan</h1>
        <p class="mt-1 text-sm text-muted-foreground">
            Ketik huruf dan angka pada gambar untuk melanjutkan proses masuk.
        </p>

        <form method="POST" action="{{ route('login.captcha.verify') }}" class="mt-6 space-y-4">
            @csrf

            <div class="flex items-center gap-3">
                <img src="{{ route('login.captcha.image') }}" alt="Gambar captcha" width="180" height="60"
                    class="h-[60px] w-[180px] rounded-md border border-border bg-white" id="captcha-image">
                <button type="button" class="text-sm text-primary hover:underline"
                    onclick="document.getElementById('captcha-image').src = '{{ route('login.captcha.image') }}?t=' + Date.now()">
                    Gambar baru
                </button>
            </div>

            <x-ui.input name="captcha" label="Kode pada gambar" autocomplete="off" autocapitalize="characters" maxlength="10" required autofocus />

            <x-ui.button type="submit" class="w-full">Verifikasi</x-ui.button>
        </form>

        <div class="mt-4 text-center text-sm">
            <a href="{{ route('login') }}" class="text-primary hover:underline">Kembali ke halaman masuk</a>
        </div>
    </x-ui.card>
</x-layouts.guest>
