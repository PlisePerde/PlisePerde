@props(['picture' => null, 'colour' => null, 'compact' => false])

{{-- The small picture of a cart or order summary line; `compact` is the 30% smaller one of the menu product list (44 px instead of 64 px). The name stands next to it, so the picture is decorative. --}}
@php
    $pixels = $compact ? 44 : 64;
@endphp
<span {{ $attributes->class(['blueprint block shrink-0 overflow-hidden border border-border', 'size-11' => $compact, 'size-16' => ! $compact]) }} data-line-picture>
    @if ($picture !== null)
        <img src="{{ $picture->thumb }}" srcset="{{ $picture->srcset }}" sizes="{{ $pixels }}px" alt="" width="{{ $pixels }}" height="{{ $pixels }}" loading="lazy" decoding="async" class="size-full object-cover">
    @elseif ($colour !== null)
        <svg aria-hidden="true" viewBox="0 0 4 4" class="size-full"><rect width="4" height="4" fill="{{ $colour }}" /></svg>
    @endif
</span>
