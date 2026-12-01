@props([
    'name',
    'label' => null,
    'options' => [],
    'multiple' => false,
    'value' => null,
    'placeholder' => null,
])

@php
    $id = $attributes->get('id', $name);
    $selected = old($name, $value);
@endphp

<div>
    @if ($label)
        <label for="{{ $id }}" class="label">{{ $label }}</label>
    @endif

    <select id="{{ $id }}" name="{{ $name }}" @if ($multiple) multiple @endif
        data-ui="select" data-options='@json(['placeholder' => $placeholder])'
        {{ $attributes->merge(['class' => 'input']) }}>
        @if ($placeholder && ! $multiple)
            <option value="">{{ $placeholder }}</option>
        @endif

        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected(! $multiple && (string) $selected === (string) $optionValue)>
                {{ $optionLabel }}
            </option>
        @endforeach

        {{ $slot }}
    </select>

    @error($name)
        <p class="mt-1 text-sm text-danger">{{ $message }}</p>
    @enderror
</div>
