<x-layouts.app title="Tambah peran">
    <div class="mx-auto max-w-2xl space-y-6">
        <x-ui.card title="Tambah peran" description="Beri nama peran dan pilih izin awalnya. Izin dapat diubah kapan saja.">
            <form method="POST" action="{{ route('admin.roles.store') }}" class="space-y-4">
                @csrf

                <x-ui.input name="name" label="Nama peran" :value="old('name')" required maxlength="100" autofocus
                    placeholder="Contoh: Operator gudang" />

                <div>
                    <p class="label">Izin</p>
                    @include('admin.roles._permissions', ['selected' => []])
                </div>

                <div class="flex flex-wrap gap-2">
                    <x-ui.button type="submit">Simpan peran</x-ui.button>
                    <x-ui.button variant="outline" :href="route('admin.roles.index')">Batal</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>
</x-layouts.app>
