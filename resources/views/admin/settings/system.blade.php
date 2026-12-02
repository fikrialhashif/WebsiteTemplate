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

        <div data-maintenance-state="{{ $maintenanceMode ? 'on' : 'off' }}"
            class="flex items-center gap-4 rounded-xl border p-5 {{ $maintenanceMode ? 'border-danger/40 bg-danger/10' : 'border-success/30 bg-success/10' }}">
            <span class="grid size-12 shrink-0 place-items-center rounded-full {{ $maintenanceMode ? 'bg-danger text-danger-foreground' : 'bg-success text-success-foreground' }}">
                @if ($maintenanceMode)
                    <x-heroicon-o-wrench-screwdriver class="size-6" />
                @else
                    <x-heroicon-o-check class="size-6" />
                @endif
            </span>
            <div>
                <p class="text-base font-semibold">{{ $maintenanceMode ? 'Sistem sedang dalam pemeliharaan' : 'Sistem berjalan normal' }}</p>
                <p class="text-sm text-muted-foreground">
                    {{ $maintenanceMode ? 'Pengguna non-superadmin tidak dapat masuk atau memakai sistem.' : 'Semua pengguna dengan akun aktif dapat masuk.' }}
                </p>
            </div>
        </div>

        <x-ui.card title="Mode pemeliharaan" description="Saat aktif, pengguna non-superadmin melihat halaman pemeliharaan dan sesi mereka dikeluarkan.">
            <form method="POST" action="{{ route('admin.settings.maintenance') }}" class="space-y-5" data-track
                x-data="{ on: {{ $maintenanceMode ? 'true' : 'false' }}, wasOn: {{ $maintenanceMode ? 'true' : 'false' }} }"
                :data-confirm="on && ! wasOn ? 'Aktifkan mode pemeliharaan? {{ $affectedSessions }} sesi non-superadmin akan langsung keluar, dan pengguna tidak dapat masuk sampai mode ini dimatikan.' : false">
                <div data-affected-sessions="{{ $affectedSessions }}" class="hidden"></div>
                @csrf
                @method('PUT')

                <x-ui.toggle name="maintenance_mode" label="Aktifkan mode pemeliharaan"
                    description="Gunakan saat memperbarui sistem atau memulihkan basis data."
                    :checked="$maintenanceMode" :disabled="! $canEdit" x-model="on" />

                <ul class="space-y-2 rounded-lg bg-muted px-4 py-3 text-sm text-muted-foreground">
                    <li class="flex gap-2"><x-heroicon-o-users class="mt-0.5 size-4 shrink-0" />
                        <span><strong class="text-foreground">{{ $affectedSessions }} sesi</strong> non-superadmin akan keluar saat mode diaktifkan.</span></li>
                    <li class="flex gap-2"><x-heroicon-o-shield-check class="mt-0.5 size-4 shrink-0" />
                        <span>Superadmin tetap dapat masuk dan mematikan mode ini kapan saja.</span></li>
                </ul>

                @if ($canEdit)
                    <x-ui.button type="submit">Simpan</x-ui.button>
                @endif
            </form>
        </x-ui.card>
    </div>
</x-layouts.app>
