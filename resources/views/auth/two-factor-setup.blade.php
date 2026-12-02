<x-layouts.guest title="Pasang 2FA">
    <x-ui.card title="Pasang aplikasi autentikator" description="Pindai kode QR, simpan kode pemulihan sekali ini, lalu verifikasi.">
        <div class="space-y-4">
            <div>{!! $inline !!}</div>
            <div class="rounded-lg border border-border p-3 text-sm">
                <p class="font-medium">Kode pemulihan</p>
                @foreach ($codes as $code)
                    <code class="mr-2">{{ $code }}</code>
                @endforeach
            </div>
            <form method="POST" action="{{ route('two-factor.verify') }}" class="space-y-4">
                @csrf
                <x-ui.input name="code" label="Kode verifikasi" autocomplete="one-time-code" required />
                <x-ui.button type="submit">Aktifkan 2FA</x-ui.button>
            </form>
        </div>
    </x-ui.card>
</x-layouts.guest>
