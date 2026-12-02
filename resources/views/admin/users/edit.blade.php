<x-layouts.app title="Ubah pengguna">
    <div class="mx-auto max-w-2xl space-y-6">
        <x-ui.card title="Ubah pengguna" description="Kosongkan kata sandi bila tidak ingin menggantinya.">
            <form method="POST" action="{{ route('admin.users.update', $user) }}" class="space-y-4">
                @csrf
                @method('PUT')

                <x-ui.input name="name" label="Nama" :value="old('name', $user->name)" required autofocus />

                <x-ui.input name="email" type="email" label="Email" :value="old('email', $user->email)" required />

                <x-ui.select name="role_id" label="Peran" :options="$roles->pluck('name', 'id')->all()"
                    :value="old('role_id', $user->role_id)" placeholder="Pilih peran" required />

                <x-ui.input name="password" type="password" label="Kata sandi baru (opsional)"
                    autocomplete="new-password" />

                <x-ui.input name="password_confirmation" type="password" label="Konfirmasi kata sandi baru"
                    autocomplete="new-password" />

                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active))
                        class="size-4 rounded border-border text-primary focus:ring-ring">
                    Aktif
                </label>

                <div class="flex flex-wrap gap-2">
                    <x-ui.button type="submit">Simpan</x-ui.button>
                    <x-ui.button variant="outline" :href="route('admin.users.index')">Batal</x-ui.button>
                </div>
            </form>
        </x-ui.card>

        @if ($user->two_factor_confirmed_at)
            <x-ui.card title="Verifikasi 2 langkah (2FA)" description="Atur ulang akan menghapus 2FA. Jika peran mewajibkan, pengguna harus pasang ulang saat masuk.">
                <form method="POST" action="{{ route('admin.users.two-factor.reset', $user) }}">
                    @csrf
                    <x-ui.button type="submit" variant="outline">Atur ulang 2FA</x-ui.button>
                </form>
            </x-ui.card>
        @endif
    </div>
</x-layouts.app>
