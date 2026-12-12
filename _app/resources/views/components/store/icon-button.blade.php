@props(['icon' => null, 'label', 'variant' => 'plain', 'href' => null, 'type' => 'button', 'tall' => false])

@php
    // outline draws the 3:1 control edge; inverse sits on a dark surface, where a light hover would hide the white mark.
    $looks = [
        'plain' => 'hover:bg-surface-sunken active:bg-surface-sunken',
        'outline' => 'border border-border-strong bg-surface hover:bg-surface-muted active:bg-surface-sunken disabled:cursor-not-allowed disabled:border-border-subtle disabled:text-text-muted',
        'inverse' => 'text-text-inverse hover:bg-text-inverse/10 active:bg-text-inverse/20',
        // An unmarked press surface laid over a whole block, which is then the control.
        'cover' => 'focus-visible:-outline-offset-2',
    ];
    $classes = 'tap inline-flex shrink-0 items-center justify-center '.($variant === 'cover' ? 'absolute inset-0 size-full ' : ($tall ? 'h-16 w-5.5 ' : 'size-11 ')).($looks[$variant] ?? $looks['plain']);
@endphp

{{-- The one icon-only control (design-system.md §8.4): 44px target, the label is its accessible name. A control that swaps between two marks leaves icon out and puts both in the slot. --}}
@if ($href !== null)
    <x-store.link :href="$href" aria-label="{{ $label }}" {{ $attributes->class($classes) }}>@if ($icon !== null)<x-store.icon :name="$icon" />@endif{{ $slot }}</x-store.link>
@else
    <button type="{{ $type }}" aria-label="{{ $label }}" {{ $attributes->class($classes) }}>@if ($icon !== null)<x-store.icon :name="$icon" />@endif{{ $slot }}</button>
@endif
