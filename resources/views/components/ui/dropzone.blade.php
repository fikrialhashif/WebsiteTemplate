@props([
    'options' => [],
])

<div data-ui="dropzone" data-options='@json($options)'
    {{ $attributes->merge(['class' => 'rounded-lg border-2 border-dashed border-border p-8 text-center text-sm text-muted-foreground']) }}>
    {{ $slot }}
</div>
