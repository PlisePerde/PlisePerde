@props(['name', 'id' => null, 'type' => 'text', 'hint' => null, 'error' => null, 'model' => null, 'debounceMs' => null, 'unitId' => null, 'small' => false])

@php
    $isFile = $type === 'file';
    $describedBy = trim(($unitId !== null ? $unitId.' ' : '').($hint !== null ? $name.'-hint ' : '').($error !== null ? $name.'-error' : ''));
@endphp

<input
    id="{{ $id ?? $name }}"
    name="{{ $name }}"
    type="{{ $type }}"
    @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
    @if ($error !== null) aria-invalid="true" @endif
    @if ($model !== null) wire:model.live.debounce.{{ max(0, (int) $debounceMs) }}ms="{{ $model }}" @endif
    {{ $attributes->class(['tap' => ! $small, 'control-compact touch-manipulation' => $small && ! $isFile, 'control' => ! $isFile, 'block w-full py-2' => $isFile, 'min-h-11' => $isFile && ! $small, 'border-(color:--input-border)' => ! $isFile && $error === null, 'border-(color:--input-border-error)' => ! $isFile && $error !== null]) }}
>
