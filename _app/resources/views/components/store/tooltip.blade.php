@props(['id', 'text' => null, 'lead' => null, 'wide' => false, 'placement' => 'top'])

@php
    $places = [
        'top' => ['box' => 'bottom-full start-1/2 -translate-x-1/2 rtl:translate-x-1/2 pb-2'],
        'bottom' => ['box' => 'top-full start-1/2 -translate-x-1/2 rtl:translate-x-1/2 pt-2'],
        'start' => ['box' => 'end-full top-1/2 -translate-y-1/2 pe-2'],
        'end' => ['box' => 'start-full top-1/2 -translate-y-1/2 ps-2'],
    ];
    $place = $places[$placement] ?? $places['top'];
    // wide: the bubble is as wide as the control it describes (top and bottom only), instead of as wide as its text.
    $box = $wide && in_array($placement, ['top', 'bottom'], true) ? ($placement === 'top' ? 'inset-x-0 max-w-none bottom-full pb-2' : 'inset-x-0 max-w-none top-full pt-2') : 'w-max '.$place['box'];
@endphp

{{-- A short hint for a control (design-system.md §8), with an optional `visual` slot (a small picture) before the text and an optional `action` slot (a link) after it: it opens on hover and on focus, stays while the pointer is over it, closes on Escape, and a tap on a touch screen toggles it. The first element inside is the trigger and is described by the bubble. --}}
@if ($text === null)
    {{ $slot }}
@else
<span x-data="storeTooltip" x-on:mouseenter="show" x-on:mouseleave="hide" x-on:focusin="show" x-on:focusout="hide" x-on:keydown.escape="hide" x-on:pointerdown="press" data-tooltip="{{ $placement }}" {{ $attributes->class('relative inline-flex') }}>
    {{ $slot }}
    <span id="{{ $id }}" x-ref="bubble" role="tooltip" x-show="open" x-cloak class="anchored-hint absolute z-(--z-dropdown) {{ $box }}"><span class="type-caption flex items-center gap-2 break-words bg-scrim px-2 py-1 text-text-inverse">@isset($visual){{ $visual }}@endisset<span class="min-w-0">@if ($lead !== null)<strong class="font-semibold">{{ $lead }}</strong> @endif{{ $text }}</span>@isset($action)<span class="shrink-0 font-semibold underline underline-offset-4">{{ $action }}</span>@endisset</span></span>
</span>
@endif
