@props(['name', 'hint' => null, 'error' => null, 'model' => null, 'debounceMs' => null])

@php
    $describedBy = trim(($hint !== null ? $name.'-hint ' : '').($error !== null ? $name.'-error' : ''));
@endphp

<textarea
    id="{{ $name }}"
    name="{{ $name }}"
    @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
    @if ($error !== null) aria-invalid="true" @endif
    @if ($model !== null) wire:model.live.debounce.{{ max(0, (int) $debounceMs) }}ms="{{ $model }}" @endif
    {{ $attributes->class(['tap control py-2', 'border-(color:--input-border)' => $error === null, 'border-(color:--input-border-error)' => $error !== null]) }}
>{{ $slot }}</textarea>
