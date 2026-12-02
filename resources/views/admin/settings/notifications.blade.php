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
            <form method="POST" action="{{ route('admin.settings.notifications') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <label class="flex items-start gap-3 rounded-lg border border-border px-4 py-3 text-sm">
                    <input type="checkbox" name="global" value="1"
                        class="mt-0.5 size-4 rounded border-border text-primary focus:ring-ring"
                        @checked($globalEmailEnabled) @disabled(! $canEdit)>

                    <span>
                        <span class="block font-medium">Aktifkan email untuk seluruh sistem</span>
                        <span class="block text-xs text-muted-foreground">
                            Jika dimatikan, semua modul berhenti mengirim email non-transaksional.
                        </span>
                    </span>
                </label>

                <div class="space-y-2">
                    <p class="text-sm font-medium">Per modul</p>

                    @foreach ($notificationModules as $module)
                        <label class="flex items-start gap-3 rounded-lg border border-border px-4 py-3 text-sm">
                            <input type="checkbox" name="modules[{{ $module['module'] }}]" value="1"
                                class="mt-0.5 size-4 rounded border-border text-primary focus:ring-ring"
                                @checked($module['enabled']) @disabled(! $canEdit)>

                            <span>
                                <span class="block font-medium">{{ $module['label'] }}</span>
                                <span class="block text-xs text-muted-foreground">{{ $module['module'] }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>

                @if ($canEdit)
                    <x-ui.button type="submit">Simpan notifikasi</x-ui.button>
                @endif
            </form>
        </x-ui.card>
    </div>
</x-layouts.app>
