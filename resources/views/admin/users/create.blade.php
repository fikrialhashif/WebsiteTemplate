<x-layouts.app title="Tambah pengguna">
    <div class="mx-auto max-w-2xl space-y-6">
        <x-ui.card title="Tambah pengguna" description="Pengguna baru wajib mengganti kata sandi saat masuk pertama.">
            <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-4">
                @csrf

                <x-ui.input name="name" label="Nama" :value="old('name')" required autofocus />

                <x-ui.input name="email" type="email" label="Email" :value="old('email')" required />

                <x-ui.input name="password" type="password" label="Kata sandi sementara" required
                    autocomplete="new-password" />

                <x-ui.input name="password_confirmation" type="password" label="Konfirmasi kata sandi" required
                    autocomplete="new-password" />

                <x-ui.select name="role_id" label="Peran" :options="$roles->pluck('name', 'id')->all()"
                    :value="old('role_id')" placeholder="Pilih peran" required />

                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', true))
                        class="size-4 rounded border-border text-primary focus:ring-ring">
                    Aktif
                </label>

                <div class="flex flex-wrap gap-2">
                    <x-ui.button type="submit">Simpan</x-ui.button>
                    <x-ui.button variant="outline" :href="route('admin.users.index')">Batal</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>
</x-layouts.app>
