@props(['name', 'label', 'hint' => null, 'error' => null, 'checked' => false, 'disabled' => false, 'value' => '1'])

@php
    $describedBy = trim(($hint !== null ? $name.'-hint ' : '').($error !== null ? $name.'-error' : ''));
@endphp

{{-- An on/off setting that takes effect at once: a native checkbox with the switch role, drawn with CSS only, so it works without JavaScript and with wire:model. --}}
<div {{ $attributes->only('class')->class('flex flex-col gap-1.5') }}>
    <label for="{{ $name }}" class="tap flex cursor-pointer items-center justify-between gap-4 text-sm text-text-strong has-[:disabled]:cursor-not-allowed has-[:disabled]:text-text-subtle">
        <span class="flex-1">{{ $label }}</span>
        <input
            id="{{ $name }}"
            name="{{ $name }}"
            type="checkbox"
            role="switch"
            value="{{ $value }}"
            @checked($checked)
            @disabled($disabled)
            @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
            @if ($error !== null) aria-invalid="true" @endif
            {{ $attributes->except('class')->class('peer sr-only') }}
        >
        <span
            aria-hidden="true"
            @class([
                'relative h-6 w-11 shrink-0 border bg-surface after:absolute after:start-0.75 after:top-0.75 after:size-4 after:bg-surface-inverse after:content-[\'\'] motion-safe:after:transition-transform',
                'peer-checked:bg-surface-inverse peer-checked:after:translate-x-5 peer-checked:after:bg-surface rtl:peer-checked:after:-translate-x-5',
                'peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-focus',
                'peer-disabled:border-border-subtle peer-disabled:after:bg-text-subtle peer-disabled:peer-checked:bg-border-subtle peer-disabled:peer-checked:after:bg-surface',
                'border-border-strong' => $error === null,
                'border-danger' => $error !== null,
            ])
        ></span>
    </label>
    @if ($hint !== null)
        <p id="{{ $name }}-hint" class="text-sm text-text-muted">{{ $hint }}</p>
    @endif
    @if ($error !== null)
        <p id="{{ $name }}-error" role="alert" class="text-sm text-danger"><span class="sr-only">{{ __('store.error_prefix') }}</span> {{ $error }}</p>
    @endif
</div>
