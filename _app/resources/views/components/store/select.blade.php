@props(['name', 'options' => [], 'selected' => null, 'hint' => null, 'error' => null, 'readonly' => false, 'id' => null])

@php
    $describedBy = trim(($hint !== null ? $name.'-hint ' : '').($error !== null ? $name.'-error' : ''));
@endphp

<select
    id="{{ $id ?? $name }}"
    name="{{ $name }}"
    @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
    @if ($error !== null) aria-invalid="true" @endif
    @if ($readonly) aria-readonly="true" data-readonly @endif
    {{ $attributes->class(['tap control', 'bg-surface-muted' => $readonly, 'border-(color:--input-border)' => $error === null, 'border-(color:--input-border-error)' => $error !== null]) }}
>
    @foreach ($readonly ? array_filter($options, static fn (string|int $key): bool => (string) $key === (string) $selected, ARRAY_FILTER_USE_KEY) : $options as $value => $optionLabel)
        <option value="{{ $value }}" @selected((string) $value === (string) $selected)>{{ $optionLabel }}</option>
    @endforeach
    {{ $slot }}
</select>
