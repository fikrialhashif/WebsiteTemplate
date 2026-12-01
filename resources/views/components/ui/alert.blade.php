@props([
    'variant' => 'info',
])

@php
    $icon = match ($variant) {
        'success' => 'heroicon-o-check-circle',
        'warning' => 'heroicon-o-exclamation-triangle',
        'danger' => 'heroicon-o-x-circle',
        default => 'heroicon-o-information-circle',
    };
@endphp

<div {{ $attributes->merge(['class' => 'alert alert-'.$variant]) }} role="alert">
    <x-dynamic-component :component="$icon" class="size-5 shrink-0" />

    <div class="min-w-0">{{ $slot }}</div>
</div>
