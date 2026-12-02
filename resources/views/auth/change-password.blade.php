<x-layouts.app title="Ubah kata sandi">
    <div class="mx-auto max-w-xl space-y-6">
        @if (session('status'))
            <x-ui.alert variant="success">{{ session('status') }}</x-ui.alert>
        @endif

        <x-ui.card title="Ubah kata sandi" :description="auth()->user()->must_change_password ? 'Anda harus mengganti kata sandi sebelum melanjutkan.' : 'Masukkan kata sandi saat ini, lalu kata sandi baru.'">
            <form method="POST" action="{{ route('password.change.update') }}" class="space-y-4">
                @csrf

                <x-ui.input name="current_password" type="password" label="Kata sandi saat ini" required
                    autocomplete="current-password" />

                <x-ui.input name="password" type="password" label="Kata sandi baru" required
                    autocomplete="new-password" />

                <x-ui.input name="password_confirmation" type="password" label="Konfirmasi kata sandi baru" required
                    autocomplete="new-password" />

                <div class="flex flex-wrap gap-2">
                    <x-ui.button type="submit">Simpan kata sandi</x-ui.button>
                    <x-ui.button variant="outline" :href="route('dashboard')">Batal</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>
</x-layouts.app>
