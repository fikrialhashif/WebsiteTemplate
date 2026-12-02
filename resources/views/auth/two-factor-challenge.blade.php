<x-layouts.guest title="Verifikasi 2FA">
    <x-ui.card title="Verifikasi kode 2FA" description="Masukkan kode dari aplikasi autentikator atau kode pemulihan.">
        <form method="POST" action="{{ route('two-factor.verify') }}" class="space-y-4">
            @csrf
            <x-ui.input name="code" label="Kode 2FA" autocomplete="one-time-code" required autofocus />
            <x-ui.button type="submit">Verifikasi</x-ui.button>
        </form>
    </x-ui.card>
</x-layouts.guest>
