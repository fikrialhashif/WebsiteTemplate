<x-layouts.app title="Ubah permission role">
    <div class="mx-auto max-w-2xl space-y-6">
        <x-ui.card :title="'Permission '.$role->name" description="Pilih permission yang dimiliki role ini.">
            <form method="POST" action="{{ route('admin.roles.update', $role) }}" class="space-y-4">
                @csrf
                @method('PUT')

                @php
                    $selected = old('permissions', $role->permissions ?? []);
                @endphp

                <div class="space-y-2">
                    @foreach ($permissions as $permission)
                        <label class="flex items-start gap-3 rounded-lg border border-border px-4 py-3 text-sm">
                            <input type="checkbox" name="permissions[]" value="{{ $permission->value }}"
                                @checked(in_array($permission->value, $selected, true))
                                class="mt-0.5 size-4 rounded border-border text-primary focus:ring-ring">

                            <span>
                                <span class="block font-medium">{{ $permission->label() }}</span>
                                <span class="block text-xs text-muted-foreground">{{ $permission->value }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>

                <div class="flex flex-wrap gap-2">
                    <x-ui.button type="submit">Simpan</x-ui.button>
                    <x-ui.button variant="outline" :href="route('admin.roles.index')">Batal</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>
</x-layouts.app>
