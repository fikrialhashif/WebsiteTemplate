@php
    $selected = old('permissions', $selected ?? []);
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

@error('permissions.*')
    <p class="text-sm text-danger">{{ $message }}</p>
@enderror
