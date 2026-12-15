@props(['picture', 'alt' => ''])

@php($large = [['url' => $picture->url, 'alt' => $alt, 'width' => $picture->width, 'height' => $picture->height]])

{{-- A picture that opens large on top of the page (U-01). The native dialog traps the focus and closes with Escape. --}}
<div x-data="zoomablePicture" {{ $attributes }}>
    <button type="button" class="tap group relative block w-full border border-border" x-on:click="openViewer(0)" aria-haspopup="dialog" data-zoom-open>
        <img src="{{ $picture->url }}" srcset="{{ $picture->srcset }}" sizes="(min-width: 768px) 24rem, 90vw" alt="{{ $alt }}" @if (filled($alt)) title="{{ $alt }}" @endif width="{{ $picture->width }}" height="{{ $picture->height }}" loading="lazy" decoding="async" class="h-auto w-full object-contain">
        <span class="type-data absolute bottom-0 inset-e-0 border border-border bg-surface px-2 py-1 text-text-strong">{{ __('wizard_details.zoom') }}</span>
    </button>
    <x-store.image-viewer :images="$large" />
</div>
