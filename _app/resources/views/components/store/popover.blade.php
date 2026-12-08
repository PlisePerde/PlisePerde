@props(['id', 'label', 'title', 'placement' => 'bottom-start'])

@php
    $places = [
        'bottom-start' => 'top-full start-0 pt-2',
        'bottom-end' => 'top-full end-0 pt-2',
        'top-start' => 'bottom-full start-0 pb-2',
        'top-end' => 'bottom-full end-0 pb-2',
        'start' => 'end-full top-0 pe-2',
        'end' => 'start-full top-0 ps-2',
    ];
@endphp

{{-- A small panel anchored to its button (design-system.md §8): focus moves into it, Escape and a press outside close it, and the focus goes back to the button. The actions slot holds the buttons at its foot. --}}
<div x-data="storePopover" x-on:keydown.escape="escape" x-on:click.outside="close" x-on:focusout="leave" data-popover="{{ $placement }}" {{ $attributes->class('relative inline-flex max-w-full') }}>
    <x-store.button variant="secondary" x-ref="trigger" aria-haspopup="dialog" aria-expanded="false" x-bind:aria-expanded="open" aria-controls="{{ $id }}" x-on:click="toggle">{{ $label }}</x-store.button>
    <div id="{{ $id }}" x-ref="panel" role="dialog" aria-labelledby="{{ $id }}-title" tabindex="-1" x-show="open" x-cloak class="anchored-panel absolute z-(--z-dropdown) w-72 {{ $places[$placement] ?? $places['bottom-start'] }}">
        <div class="flex min-w-0 flex-col gap-action border border-border-subtle bg-surface p-card">
            <div class="flex items-start justify-between gap-2">
                <h3 id="{{ $id }}-title" class="type-card-title min-w-0 self-center break-words">{{ $title }}</h3>
                <x-store.icon-button icon="x-mark" :label="__('overlays.popover.close')" class="-m-3" x-on:click="escape" />
            </div>
            <div class="type-body min-w-0 break-words">{{ $slot }}</div>
            @isset($actions)
                <div class="flex flex-wrap justify-end gap-2">{{ $actions }}</div>
            @endisset
        </div>
    </div>
</div>
