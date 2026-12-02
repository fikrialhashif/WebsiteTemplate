<x-layouts.app title="Pemeliharaan">
    @php
        $canEdit = auth()->user()->can(\App\Enums\Permission::SettingsUpdate->value);
    @endphp

    <div class="mx-auto max-w-3xl space-y-6">
        <div>
            <h2 class="text-xl font-semibold tracking-tight">Pemeliharaan</h2>
            <p class="mt-1 text-sm text-muted-foreground">Kunci akses sistem untuk pemeliharaan; hanya superadmin yang tetap dapat masuk.</p>
        </div>

        @include('admin.settings._errors')

        <x-ui.card title="Mode pemeliharaan" description="Saat aktif, pengguna non-superadmin melihat halaman pemeliharaan dan sesi mereka dikeluarkan.">
            <form method="POST" action="{{ route('admin.settings.maintenance') }}" class="flex items-center justify-between gap-4">
                @csrf
                @method('PUT')
                <x-ui.toggle name="maintenance_mode" :label="$maintenanceMode ? 'Aktif' : 'Nonaktif'" :checked="$maintenanceMode" />
                <x-ui.button type="submit" variant="outline">Simpan</x-ui.button>
            </form>
        </x-ui.card>
    </div>
</x-layouts.app>
