@props(['label', 'collapsible' => false, 'open' => true, 'id' => null])

@php
    $panelId = ($id ?? 'filter-group-'.substr(md5($label.'|'.$attributes->get('wire:key')), 0, 8)).'-panel';
@endphp

<fieldset {{ $attributes->class('group-rule flex min-w-0 flex-col gap-title-desc pb-stack') }} @if ($id !== null) id="{{ $id }}" @endif @if ($collapsible) x-data="{ open: @js($open) }" @endif>
    @if ($collapsible)
        <legend class="contents">
            <button type="button" class="tap type-label flex w-full min-w-0 items-center justify-between gap-action text-start text-text-strong hover:bg-surface-muted" aria-controls="{{ $panelId }}" aria-expanded="{{ $open ? 'true' : 'false' }}" x-bind:aria-expanded="open" x-on:click="open = ! open">
                <span class="min-w-0 break-words">{{ $label }}</span>
                <x-store.icon name="chevron-down" size="sm" class="motion-safe:transition-transform" x-bind:class="open ? 'rotate-180' : ''" />
            </button>
        </legend>
        <div id="{{ $panelId }}" x-show="open" x-collapse>{{ $slot }}</div>
    @else
        <legend class="type-label float-start w-full break-words pb-title-desc text-text-strong">{{ $label }}</legend>
        <div class="clear-both">{{ $slot }}</div>
    @endif
</fieldset>
