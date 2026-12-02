<x-layouts.app title="Tampilan">
    @php
        $canEdit = auth()->user()->can(\App\Enums\Permission::SettingsUpdate->value);
        $presets = [
            ['name' => 'Teal', 'primary' => '#0f766e', 'secondary' => '#d97706'],
            ['name' => 'Indigo', 'primary' => '#4f46e5', 'secondary' => '#f59e0b'],
            ['name' => 'Mawar', 'primary' => '#be123c', 'secondary' => '#0ea5e9'],
            ['name' => 'Hijau', 'primary' => '#15803d', 'secondary' => '#a16207'],
            ['name' => 'Batu', 'primary' => '#334155', 'secondary' => '#ea580c'],
        ];
        $radiusValue = (float) str_replace('rem', '', $theme['radius']);
        $modes = ['light' => ['Terang', 'heroicon-o-sun'], 'dark' => ['Gelap', 'heroicon-o-moon'], 'system' => ['Sistem', 'heroicon-o-computer-desktop']];
    @endphp

    <div class="mx-auto max-w-5xl space-y-6">
        <div>
            <h2 class="text-xl font-semibold tracking-tight">Tampilan</h2>
            <p class="mt-1 text-sm text-muted-foreground">Warna utama, warna sekunder, kebulatan sudut, dan mode terang/gelap/sistem.</p>
        </div>

        @include('admin.settings._errors')

        <form method="POST" action="{{ route('admin.settings.theme') }}" data-track
            class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]"
            x-data="{
                primary: '{{ $theme['primary'] }}',
                secondary: '{{ $theme['secondary'] }}',
                radius: {{ $radiusValue }},
                mode: '{{ $theme['mode'] }}',
                get radiusText() { return parseFloat(Number(this.radius).toFixed(2)) + 'rem' },
                contrast(hex) {
                    const [r, g, b] = [1, 3, 5].map((i) => parseInt(hex.slice(i, i + 2), 16) / 255).map((c) => c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4);
                    return 0.2126 * r + 0.7152 * g + 0.0722 * b > 0.4 ? '#0b1220' : '#ffffff';
                },
                preset(p, s) { this.primary = p; this.secondary = s; $dispatch('input') },
            }">
            @csrf
            @method('PUT')

            <div class="space-y-6">
                <x-ui.card title="Tema warna" description="Pilih paduan siap pakai atau atur sendiri.">
                    <div class="space-y-5">
                        <div>
                            <p class="label">Paduan siap pakai</p>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($presets as $preset)
                                    <button type="button" data-preset="{{ $preset['name'] }}" @disabled(! $canEdit)
                                        @click="preset('{{ $preset['primary'] }}', '{{ $preset['secondary'] }}')"
                                        class="flex items-center gap-2 rounded-lg border border-border px-3 py-2 text-sm transition-colors hover:bg-muted disabled:opacity-60"
                                        :class="primary === '{{ $preset['primary'] }}' && secondary === '{{ $preset['secondary'] }}' ? 'border-primary bg-primary/5' : ''">
                                        <span class="flex -space-x-1">
                                            <span class="size-4 rounded-full ring-2 ring-surface" style="background: {{ $preset['primary'] }}"></span>
                                            <span class="size-4 rounded-full ring-2 ring-surface" style="background: {{ $preset['secondary'] }}"></span>
                                        </span>
                                        {{ $preset['name'] }}
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <x-ui.input name="primary" type="color" label="Warna utama" x-model="primary" :value="$theme['primary']" required :disabled="! $canEdit" />
                            <x-ui.input name="secondary" type="color" label="Warna sekunder" x-model="secondary" :value="$theme['secondary']" required :disabled="! $canEdit" />
                        </div>
                    </div>
                </x-ui.card>

                <x-ui.card title="Bentuk dan mode">
                    <div class="space-y-5">
                        <div>
                            <label for="radius-slider" class="label">
                                Kebulatan sudut: <span class="font-mono text-muted-foreground" x-text="radiusText">{{ $theme['radius'] }}</span>
                            </label>
                            <input id="radius-slider" type="range" min="0.1" max="2" step="0.05" x-model="radius" @disabled(! $canEdit)
                                class="h-2 w-full cursor-pointer accent-primary disabled:cursor-not-allowed">
                            <input type="hidden" name="radius" :value="radiusText" value="{{ $theme['radius'] }}">
                            <div class="mt-1 flex justify-between text-xs text-muted-foreground"><span>Tajam</span><span>Bulat</span></div>
                        </div>

                        <fieldset>
                            <legend class="label">Mode awal</legend>
                            <div class="grid grid-cols-3 gap-2">
                                @foreach ($modes as $value => [$label, $icon])
                                    <label class="flex cursor-pointer flex-col items-center gap-1 rounded-lg border border-border px-3 py-3 text-sm transition-colors hover:bg-muted has-[:checked]:border-primary has-[:checked]:bg-primary/5 has-[:checked]:text-primary has-[:disabled]:cursor-not-allowed has-[:disabled]:opacity-60">
                                        <input type="radio" name="mode" value="{{ $value }}" x-model="mode" class="sr-only" @disabled(! $canEdit)>
                                        <x-dynamic-component :component="$icon" class="size-5" />
                                        {{ $label }}
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                    </div>
                </x-ui.card>

                @error('primary') <p class="text-sm text-danger">{{ $message }}</p> @enderror
                @error('secondary') <p class="text-sm text-danger">{{ $message }}</p> @enderror
                @error('radius') <p class="text-sm text-danger">{{ $message }}</p> @enderror

                @if ($canEdit)
                    <x-ui.button type="submit">Simpan tema</x-ui.button>
                @endif
            </div>

            <div class="lg:sticky lg:top-24">
                <p class="mb-2 text-sm font-medium">Pratinjau langsung</p>

                <div data-theme-preview
                    class="space-y-4 rounded-xl border border-border bg-background p-4 text-foreground"
                    :style="`--primary: ${primary}; --primary-foreground: ${contrast(primary)}; --secondary: ${secondary}; --secondary-foreground: ${contrast(secondary)}; --ring: ${primary}; --radius: ${radiusText}`">
                    <div class="card space-y-3 p-4">
                        <p class="text-sm font-semibold">Kartu contoh</p>
                        <p class="text-xs text-muted-foreground">Begini tampilan tombol, lencana, dan isian dengan pengaturan Anda.</p>
                        <div class="flex flex-wrap gap-2">
                            <span class="btn btn-primary btn-sm">Utama</span>
                            <span class="btn btn-secondary btn-sm">Sekunder</span>
                            <span class="btn btn-outline btn-sm">Garis tepi</span>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <span class="badge badge-primary">Aktif</span>
                            <span class="badge badge-secondary">Sekunder</span>
                        </div>
                        <input type="text" class="input" value="Contoh isian" tabindex="-1" readonly>
                    </div>

                    <div class="space-y-1">
                        <span class="nav-link nav-link-active pointer-events-none">Menu aktif</span>
                        <span class="nav-link pointer-events-none">Menu biasa</span>
                    </div>
                </div>

                <p class="mt-2 text-xs text-muted-foreground">Mode terang/gelap mengikuti pilihan Anda saat ini; pratinjau belum mengubahnya.</p>
            </div>
        </form>
    </div>
</x-layouts.app>
