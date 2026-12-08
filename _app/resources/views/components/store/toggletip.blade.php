@props(['id', 'text', 'label' => null, 'placement' => 'bottom-start'])

@php
    $places = [
        'bottom-start' => 'top-full start-0 pt-2',
        'bottom-end' => 'top-full end-0 pt-2',
        'top-start' => 'bottom-full start-0 pb-2',
        'top-end' => 'bottom-full end-0 pb-2',
    ];
@endphp

{{-- A hint that opens on a press (design-system.md §8): the button keeps the focus, the text is read out once through the live region, Escape or a press outside closes it. --}}
<span x-data="storePopover(@js($text))" x-on:keydown.escape="escape" x-on:click.outside="close" x-on:focusout="leave" data-toggletip {{ $attributes->class('relative inline-flex items-center') }}>
    <button type="button" x-ref="trigger" aria-expanded="false" x-bind:aria-expanded="open" aria-controls="{{ $id }}" aria-label="{{ $label ?? __('overlays.toggletip.label') }}" x-on:click="toggle" class="tap inline-flex size-11 items-center justify-center text-text-body hover:text-text-strong">
        <x-store.icon name="information-circle" size="md" />
    </button>
    <span id="{{ $id }}" x-ref="panel" x-show="open" x-cloak class="anchored-hint absolute z-(--z-dropdown) w-max {{ $places[$placement] ?? $places['bottom-start'] }}"><span class="type-body block min-w-0 break-words border border-border-subtle bg-surface p-action text-text-strong">{{ $slot->isEmpty() ? $text : $slot }}</span></span>
    <span role="status" class="sr-only" x-text="announcement"></span>
</span>
