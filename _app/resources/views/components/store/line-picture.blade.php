@props(['picture' => null, 'colour' => null, 'compact' => false, 'zoom' => false, 'alt' => ''])

{{-- The small picture of a cart or order summary line; `compact` is the 30% smaller one of the menu product list (44 px instead of 64 px). The name stands next to it, so the picture is decorative.
     `zoom` (a real photograph only) makes it a button: a pointer over it or the focus on it shows a larger picture beside it, and a press opens the large viewer of the shop (image-viewer). --}}
@php
    $pixels = $compact ? 44 : 64;
    $zoomed = $zoom && $picture !== null && ! $compact;
    $large = $zoomed ? [['url' => $picture->url, 'alt' => $alt, 'width' => $picture->width, 'height' => $picture->height]] : [];
@endphp
@if ($zoomed)
    <div x-data="zoomablePicture" class="group relative shrink-0" data-line-zoom>
        <button type="button" class="tap block cursor-zoom-in" x-on:click="openViewer(0)" aria-haspopup="dialog" aria-label="{{ __('wizard_details.zoom') }}{{ $alt !== '' ? ': '.$alt : '' }}" data-zoom-open>
            <span {{ $attributes->class(['blueprint block overflow-hidden border border-border', 'size-16']) }} data-line-picture>
                <img src="{{ $picture->thumb }}" srcset="{{ $picture->srcset }}" sizes="{{ $pixels }}px" alt="" width="{{ $pixels }}" height="{{ $pixels }}" loading="lazy" decoding="async" class="size-full object-cover">
            </span>
        </button>
        <span class="pointer-events-none absolute inset-s-0 top-full z-20 mt-2 hidden size-64 border border-border bg-surface group-focus-within:block group-hover:block" data-line-zoom-preview>
            <img src="{{ $picture->thumb }}" srcset="{{ $picture->srcset }}" sizes="256px" alt="" width="256" height="256" loading="lazy" decoding="async" class="size-full object-cover">
        </span>
        <x-store.image-viewer :images="$large" />
    </div>
@else
<span {{ $attributes->class(['blueprint block shrink-0 overflow-hidden border border-border', 'size-11' => $compact, 'size-16' => ! $compact]) }} data-line-picture>
    @if ($picture !== null)
        <img src="{{ $picture->thumb }}" srcset="{{ $picture->srcset }}" sizes="{{ $pixels }}px" alt="" width="{{ $pixels }}" height="{{ $pixels }}" loading="lazy" decoding="async" class="size-full object-cover">
    @elseif ($colour !== null)
        <svg aria-hidden="true" viewBox="0 0 4 4" class="size-full"><rect width="4" height="4" fill="{{ $colour }}" /></svg>
    @endif
</span>
@endif
