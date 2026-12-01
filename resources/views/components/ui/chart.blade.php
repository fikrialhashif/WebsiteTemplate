@props([
    'options' => [],
    'height' => 260,
])

<div data-ui="chart" data-options='@json($options)' style="height: {{ $height }}px"
    {{ $attributes->merge(['class' => 'w-full']) }}></div>
