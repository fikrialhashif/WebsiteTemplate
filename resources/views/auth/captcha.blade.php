<x-layouts.guest title="Verifikasi keamanan">
    <x-ui.card>
        <h1 class="text-xl font-semibold tracking-tight">Verifikasi keamanan</h1>
        <p class="mt-1 text-sm text-muted-foreground">
            Selesaikan captcha untuk melanjutkan proses masuk.
        </p>

        @if (! $siteKey)
            <x-ui.alert variant="danger" class="mt-4">
                Captcha aktif tetapi site key belum dikonfigurasi. Hubungi superadmin.
            </x-ui.alert>
        @else
            <form method="POST" action="{{ route('login.captcha.verify') }}" class="mt-6 space-y-4">
                @csrf

                <div class="cf-turnstile" data-sitekey="{{ $siteKey }}" data-theme="auto"></div>

                @error('cf-turnstile-response')
                    <p class="text-sm text-danger">{{ $message }}</p>
                @enderror

                <x-ui.button type="submit" class="w-full">Verifikasi</x-ui.button>
            </form>

            <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
        @endif

        <div class="mt-4 text-center text-sm">
            <a href="{{ route('login') }}" class="text-primary hover:underline">Kembali ke halaman masuk</a>
        </div>
    </x-ui.card>
</x-layouts.guest>
