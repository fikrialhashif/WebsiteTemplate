<x-layouts.guest title="Verifikasi 2FA">
    <x-ui.card title="Verifikasi dua langkah" description="Masukkan kode dari aplikasi authenticator atau recovery code.">
        <form method="POST" action="{{ route('two-factor.verify') }}" class="space-y-4">
            @csrf
            <x-ui.input name="code" label="Kode" required autofocus />
            <x-ui.button type="submit" class="w-full">Verifikasi</x-ui.button>
        </form>
    </x-ui.card>
</x-layouts.guest>
