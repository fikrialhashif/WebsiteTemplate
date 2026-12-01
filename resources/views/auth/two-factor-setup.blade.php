<x-layouts.guest title="Setup 2FA">
    <x-ui.card title="Setup authenticator" description="Scan QR, simpan recovery codes sekali ini, lalu verifikasi.">
        <div class="space-y-4">
            <div>{!! $inline !!}</div>
            <div class="rounded-lg border border-border p-3 text-sm">
                <p class="font-medium">Recovery codes</p>
                @foreach ($codes as $code)
                    <code class="mr-2">{{ $code }}</code>
                @endforeach
            </div>
            <a href="{{ route('dashboard') }}" class="btn btn-primary">Lanjut</a>
        </div>
    </x-ui.card>
</x-layouts.guest>
