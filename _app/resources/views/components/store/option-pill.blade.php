@props(['selected' => false, 'disabled' => false, 'reason' => null])

@php
    // The id comes from what the pill is, never from chance, so a Livewire update does not rewrite it.
    $reasonId = $disabled && filled($reason) ? 'pill-reason-'.substr(md5($reason.'|'.$attributes->get('wire:key').'|'.$attributes->get('wire:click').'|'.$slot), 0, 10) : null;
@endphp

{{-- A blocked value stays focusable and says why in words under it (a touch screen has no hover); the server refuses it when it is pressed. --}}
<button
    type="button"
    aria-pressed="{{ $selected ? 'true' : 'false' }}"
    @if ($disabled) aria-disabled="true" @endif
    @if ($reasonId !== null) aria-describedby="{{ $reasonId }}" @endif
    {{ ($disabled ? $attributes->except(['wire:click']) : $attributes)->class([
        'tap type-label inline-flex min-w-11 max-w-full flex-col items-center justify-center wrap-anywhere border px-4 py-title-desc-tight',
        'border-border-emphasis bg-surface-inverse text-text-inverse active:bg-action-dark-hover' => $selected,
        'border-border-strong bg-surface text-text-strong hover:border-border-emphasis active:bg-surface-sunken' => ! $selected && ! $disabled,
        'cursor-not-allowed border-border-subtle bg-surface text-text-muted' => $disabled && ! $selected,
    ]) }}
><span @class(['min-w-0', 'line-through' => $disabled])>{{ $slot }}</span>@if ($reasonId !== null)<span id="{{ $reasonId }}" class="type-caption min-w-0" aria-hidden="true" data-option-reason>{{ $reason }}</span>@endif</button>
