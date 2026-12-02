<x-layouts.app title="Tampilan">
    @php
        $canEdit = auth()->user()->can(\App\Enums\Permission::SettingsUpdate->value);
    @endphp

    <div class="mx-auto max-w-3xl space-y-6">
        <div>
            <h2 class="text-xl font-semibold tracking-tight">Tampilan</h2>
            <p class="mt-1 text-sm text-muted-foreground">Warna utama, warna sekunder, radius, dan mode terang/gelap/sistem.</p>
        </div>

        @include('admin.settings._errors')

        <x-ui.card title="Tema" description="Atur warna utama, warna sekunder, radius, dan mode awal tema.">
            <form method="POST" action="{{ route('admin.settings.theme') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.input name="primary" type="color" label="Warna utama" :value="$theme['primary']" required :disabled="! $canEdit" />
                    <x-ui.input name="secondary" type="color" label="Warna sekunder" :value="$theme['secondary']" required :disabled="! $canEdit" />
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.input name="radius" label="Radius (rem)" :value="$theme['radius']" required :disabled="! $canEdit" />
                    <x-ui.select name="mode" label="Mode awal" :options="['light' => 'Terang', 'dark' => 'Gelap', 'system' => 'Sistem']" :value="$theme['mode']" :disabled="! $canEdit" />
                </div>
                @error('primary') <p class="text-sm text-danger">{{ $message }}</p> @enderror
                @error('secondary') <p class="text-sm text-danger">{{ $message }}</p> @enderror
                @error('radius') <p class="text-sm text-danger">{{ $message }}</p> @enderror

                @if ($canEdit)
                    <x-ui.button type="submit">Simpan tema</x-ui.button>
                @endif
            </form>
        </x-ui.card>
    </div>
</x-layouts.app>
