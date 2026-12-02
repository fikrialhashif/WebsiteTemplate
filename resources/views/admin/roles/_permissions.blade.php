@php
    $selected = old('permissions', $selected ?? []);

    $moduleLabels = [
        'dashboard' => 'Beranda',
        'users' => 'Pengguna',
        'roles' => 'Peran',
        'activity-log' => 'Log aktivitas',
        'settings' => 'Pengaturan',
        'security' => 'Keamanan',
        'backups' => 'Cadangan',
        'env' => 'Konfigurasi .env',
        'checklist' => 'Daftar periksa rilis',
        'files' => 'Berkas',
    ];

    $groups = collect($permissions)->groupBy(fn ($permission) => explode('.', $permission->value)[0]);
@endphp

<div class="space-y-3" x-data="{ chosen: {{ count($selected) }}, total: {{ count($permissions) }} }"
    @change="chosen = $el.querySelectorAll('input[name=\'permissions[]\']:checked').length">
    <p class="text-sm text-muted-foreground"><span class="font-medium text-foreground" x-text="chosen">{{ count($selected) }}</span> dari {{ count($permissions) }} izin dipilih.</p>

    @foreach ($groups as $module => $items)
        <fieldset data-permission-group="{{ $module }}" class="rounded-lg border border-border"
            x-data="{
                boxes() { return [...$el.querySelectorAll('input[name=\'permissions[]\']')] },
                get all() { return this.boxes().every((box) => box.checked) },
                toggle() { const on = ! this.all; this.boxes().forEach((box) => box.checked = on); $dispatch('change') },
            }">
            <legend class="sr-only">{{ $moduleLabels[$module] ?? $module }}</legend>

            <div class="flex items-center justify-between gap-3 border-b border-border bg-muted/50 px-4 py-2.5">
                <p class="text-sm font-medium">{{ $moduleLabels[$module] ?? $module }}</p>
                <button type="button" @click="toggle()" class="text-xs text-primary hover:underline"
                    x-text="all ? 'Kosongkan' : 'Pilih semua'">Pilih semua</button>
            </div>

            <div class="divide-y divide-border">
                @foreach ($items as $permission)
                    <label class="flex cursor-pointer items-start gap-3 px-4 py-3 text-sm transition-colors hover:bg-muted/50">
                        <input type="checkbox" name="permissions[]" value="{{ $permission->value }}"
                            @checked(in_array($permission->value, $selected, true))
                            class="mt-0.5 size-4 rounded border-border text-primary focus:ring-ring">

                        <span>
                            <span class="block font-medium">{{ $permission->label() }}</span>
                            <span class="block font-mono text-xs text-muted-foreground">{{ $permission->value }}</span>
                        </span>
                    </label>
                @endforeach
            </div>
        </fieldset>
    @endforeach
</div>

@error('permissions.*')
    <p class="text-sm text-danger">{{ $message }}</p>
@enderror
