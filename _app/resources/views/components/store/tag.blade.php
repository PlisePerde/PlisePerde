@props(['label', 'variant' => 'neutral', 'size' => 'md', 'selectable' => false, 'selected' => false, 'dismissible' => false, 'removeLabel' => null])

@php
    $variants = [
        'neutral' => 'border-border-subtle bg-surface-muted text-text-strong',
        'info' => 'border-info bg-surface text-info',
        'success' => 'border-success bg-surface text-success',
        'warning' => 'border-warning bg-surface text-warning',
        'danger' => 'border-danger bg-surface text-danger',
    ];
    $sizes = ['md' => 'min-h-7', 'sm' => 'min-h-5'];
    $tone = $variants[$variant] ?? $variants['neutral'];
    $removeText = $removeLabel ?? __('overlays.tag.remove', ['label' => $label]);
@endphp

{{-- One tag (design-system.md §8): a short label of a thing the item has. Static it only describes (a badge states a status and a filter chip is a removable search filter); selectable it switches on and off like a toggle button; dismissible it can be taken away. Interactive tags are the one chip (x-store.chip); a long label wraps and is never cut. --}}
@if ($selectable)
    <x-store.chip :selected="(bool) $selected" x-data="storeTag({{ $selected ? 'true' : 'false' }})" x-bind:aria-pressed="selected" x-bind:data-selected="selected" x-on:click="toggle" {{ $attributes }} data-tag="selectable">{{ $label }}</x-store.chip>
@elseif ($dismissible)
    <x-store.chip :removable="true" :remove-label="$removeText" x-data="storeTag" x-show="visible" x-on:click="remove" {{ $attributes->class($tone) }} data-tag="dismissible">{{ $label }}</x-store.chip>
@else
    <span {{ $attributes->class(['type-data inline-flex max-w-full min-w-0 items-center border px-2 py-1', $tone, $sizes[$size] ?? $sizes['md']]) }} data-tag="static"><span class="min-w-0 break-words">{{ $label }}</span></span>
@endif
