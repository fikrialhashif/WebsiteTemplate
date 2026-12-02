<x-layouts.app title="Notifikasi email">
    @php
        $canEdit = auth()->user()->can(\App\Enums\Permission::SettingsUpdate->value);
    @endphp

    <div class="mx-auto max-w-3xl space-y-6">
        <div>
            <h2 class="text-xl font-semibold tracking-tight">Notifikasi email</h2>
            <p class="mt-1 text-sm text-muted-foreground">Matikan email non-transaksional untuk seluruh sistem atau modul tertentu.</p>
        </div>

        @include('admin.settings._errors')

        <x-ui.card title="Notifikasi email" description="Matikan seluruh email non-transaksional atau hanya untuk modul tertentu.">
            <form method="POST" action="{{ route('admin.settings.notifications') }}" class="space-y-5" data-track
                x-data="{ global: {{ $globalEmailEnabled ? 'true' : 'false' }} }">
                @csrf
                @method('PUT')

                <div class="rounded-lg border border-border px-4 py-4">
                    <x-ui.toggle name="global" label="Aktifkan email untuk seluruh sistem"
                        description="Jika dimatikan, semua modul berhenti mengirim email non-transaksional."
                        :checked="$globalEmailEnabled" :disabled="! $canEdit" x-model="global" />
                </div>

                <div class="space-y-1 transition-opacity duration-200" :class="global ? '' : 'opacity-50'">
                    <p class="text-sm font-medium">Per modul</p>
                    <p class="text-xs text-muted-foreground" x-show="! global" x-cloak>Dinonaktifkan oleh pengaturan seluruh sistem di atas.</p>

                    <div class="mt-2 divide-y divide-border rounded-lg border border-border">
                        @foreach ($notificationModules as $module)
                            <div class="px-4 py-3">
                                <x-ui.toggle :name="'modules['.$module['module'].']'" :label="$module['label']"
                                    :description="$module['module']" :checked="$module['enabled']" :disabled="! $canEdit" />
                            </div>
                        @endforeach
                    </div>
                </div>

                @if ($canEdit)
                    <x-ui.button type="submit">Simpan notifikasi</x-ui.button>
                @endif
            </form>
        </x-ui.card>
    </div>
</x-layouts.app>
