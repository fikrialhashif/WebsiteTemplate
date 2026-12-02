<x-layouts.app title="Ubah izin peran">
    <div class="mx-auto max-w-2xl space-y-6">
        <x-ui.card :title="'Izin '.$role->name" description="Pilih izin yang dimiliki peran ini.">
            <form method="POST" action="{{ route('admin.roles.update', $role) }}" class="space-y-4">
                @csrf
                @method('PUT')

                @include('admin.roles._permissions', ['selected' => $role->permissions ?? []])

                <div class="flex flex-wrap gap-2">
                    <x-ui.button type="submit">Simpan</x-ui.button>
                    <x-ui.button variant="outline" :href="route('admin.roles.index')">Batal</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>
</x-layouts.app>
