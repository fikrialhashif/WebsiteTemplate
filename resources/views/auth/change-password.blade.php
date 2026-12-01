<x-layouts.app title="Ubah password">
    <div class="mx-auto max-w-xl space-y-6">
        @if (session('status'))
            <x-ui.alert variant="success">{{ session('status') }}</x-ui.alert>
        @endif

        <x-ui.card title="Ubah password" description="Anda harus mengganti password sebelum melanjutkan.">
            <form method="POST" action="{{ route('password.change.update') }}" class="space-y-4">
                @csrf

                <x-ui.input name="current_password" type="password" label="Password saat ini" required
                    autocomplete="current-password" />

                <x-ui.input name="password" type="password" label="Password baru" required
                    autocomplete="new-password" />

                <x-ui.input name="password_confirmation" type="password" label="Konfirmasi password baru" required
                    autocomplete="new-password" />

                <div class="flex flex-wrap gap-2">
                    <x-ui.button type="submit">Simpan password</x-ui.button>
                    <x-ui.button variant="outline" :href="route('dashboard')">Batal</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>
</x-layouts.app>
