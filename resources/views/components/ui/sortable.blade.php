@props([
    'options' => [],
])

<div data-ui="sortable" data-options='@json($options)' {{ $attributes }}>
    {{ $slot }}
</div>
