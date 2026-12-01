@props([
    'title' => null,
    'description' => null,
    'bodyClass' => 'p-6',
])

<div {{ $attributes->merge(['class' => 'card']) }}>
    @if ($title || $description)
        <div class="border-b border-border px-6 py-4">
            @if ($title)
                <h3 class="text-base font-semibold text-foreground">{{ $title }}</h3>
            @endif

            @if ($description)
                <p class="mt-1 text-sm text-muted-foreground">{{ $description }}</p>
            @endif
        </div>
    @endif

    <div class="{{ $bodyClass }}">
        {{ $slot }}
    </div>
</div>
