@props(['label', 'id' => null, 'hideAtLg' => true])

@php
    $hasActions = isset($actions) && ! $actions->isEmpty();
@endphp

{{-- The one action bar at the bottom of the screen (spec 064). It stands on --bottom-chrome, above the tab bar and the cookie banner, and goes back into the flow on a very low screen. The default slot holds the price or the status, the actions slot the buttons. The price column keeps the width of its text, so the buttons drop to their own row instead of squeezing it; a bar that would take more than a quarter of the screen stands in the flow. A bar marked data-bar-yields (the comparison bar) also stands in the flow while another bar or the cookie banner holds the bottom (bottom-bar.js). --}}
<section @if ($id !== null) id="{{ $id }}" @endif aria-label="{{ $label }}" {{ $attributes->class(['bottom-bar', 'lg:hidden' => $hideAtLg]) }} data-bottom-bar>
    @if (! $slot->isEmpty())
        <div class="min-w-0 flex-auto">{{ $slot }}</div>
    @endif
    @if ($hasActions)
        <div class="flex max-w-full flex-wrap items-center justify-end gap-action">{{ $actions }}</div>
    @endif
</section>
