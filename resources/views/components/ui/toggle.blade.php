@props([
    'name',
    'label',
    'description' => null,
    'value' => '1',
    'checked' => false,
])

{{-- Sakelar on/off; tetap berupa checkbox biasa sehingga nilai form tidak berubah. --}}
<label class="group flex cursor-pointer items-start justify-between gap-4 has-[:disabled]:cursor-not-allowed has-[:disabled]:opacity-60">
    <span class="min-w-0">
        <span class="block text-sm font-medium">{{ $label }}</span>
        @if ($description)
            <span class="mt-0.5 block text-xs text-muted-foreground">{{ $description }}</span>
        @endif
    </span>

    <input type="checkbox" role="switch" name="{{ $name }}" value="{{ $value }}" @checked($checked) {{ $attributes->class('peer sr-only') }}>

    <span aria-hidden="true"
        class="relative mt-0.5 h-6 w-11 shrink-0 rounded-full bg-border transition-colors duration-150 peer-checked:bg-primary peer-focus-visible:ring-2 peer-focus-visible:ring-ring peer-focus-visible:ring-offset-2 peer-focus-visible:ring-offset-background after:absolute after:top-0.5 after:left-0.5 after:size-5 after:rounded-full after:bg-surface after:shadow-sm after:transition-transform after:duration-150 peer-checked:after:translate-x-5"></span>
</label>
