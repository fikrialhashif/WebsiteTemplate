<x-layouts.guest title="Verifikasi 2FA">
    <x-ui.card title="Verifikasi kode 2FA" description="Masukkan kode dari aplikasi autentikator atau kode pemulihan.">
        <form method="POST" action="{{ route('two-factor.verify') }}" class="space-y-4" x-data="{ recovery: false }">
            @csrf
            <x-ui.input name="code" label="Kode 2FA" autocomplete="one-time-code" required autofocus
                ::inputmode="recovery ? 'text' : 'numeric'" ::placeholder="recovery ? 'Kode pemulihan' : '000000'"
                class="text-center font-mono text-lg tracking-widest" />

            <button type="button" @click="recovery = ! recovery; $nextTick(() => $el.form.code.focus())"
                class="text-sm text-primary hover:underline" x-text="recovery ? 'Pakai kode dari aplikasi' : 'Pakai kode pemulihan'">Pakai kode pemulihan</button>

            <x-ui.button type="submit" class="w-full">Verifikasi</x-ui.button>
        </form>
    </x-ui.card>
</x-layouts.guest>
