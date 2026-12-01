@props([
    'name',
    'label' => null,
    'options' => [],
    'value' => null,
])

@php
    $id = $attributes->get('id', $name);
@endphp

<div>
    @if ($label)
        <label for="{{ $id }}" class="label">{{ $label }}</label>
    @endif

    <input id="{{ $id }}" name="{{ $name }}" type="text" value="{{ old($name, $value) }}" autocomplete="off"
        data-ui="date-picker" data-options='@json($options)' {{ $attributes->merge(['class' => 'input']) }} />

    @error($name)
        <p class="mt-1 text-sm text-danger">{{ $message }}</p>
    @enderror
</div>
