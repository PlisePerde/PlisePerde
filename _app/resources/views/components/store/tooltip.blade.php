@props(['id', 'text', 'placement' => 'top'])

@php
    $places = [
        'top' => ['box' => 'bottom-full start-1/2 -translate-x-1/2 rtl:translate-x-1/2 pb-2'],
        'bottom' => ['box' => 'top-full start-1/2 -translate-x-1/2 rtl:translate-x-1/2 pt-2'],
        'start' => ['box' => 'end-full top-1/2 -translate-y-1/2 pe-2'],
        'end' => ['box' => 'start-full top-1/2 -translate-y-1/2 ps-2'],
    ];
    $place = $places[$placement] ?? $places['top'];
@endphp

{{-- A short hint for a control (design-system.md §8): it opens on hover and on focus, stays while the pointer is over it, closes on Escape, and a tap on a touch screen toggles it. The first element inside is the trigger and is described by the bubble. --}}
<span x-data="storeTooltip" x-on:mouseenter="show" x-on:mouseleave="hide" x-on:focusin="show" x-on:focusout="hide" x-on:keydown.escape="hide" x-on:pointerdown="press" data-tooltip="{{ $placement }}" {{ $attributes->class('relative inline-flex') }}>
    {{ $slot }}
    <span id="{{ $id }}" x-ref="bubble" role="tooltip" x-show="open" x-cloak class="anchored-hint absolute z-(--z-dropdown) w-max {{ $place['box'] }}"><span class="type-caption block break-words bg-scrim px-2 py-1 text-text-inverse">{{ $text }}</span></span>
</span>
