@props(['images', 'productName'])

@php
    $large = array_map(static fn (array $image): array => ['url' => $image['url'], 'alt' => ($image['alt'] ?? '') ?: $productName, 'width' => $image['width'] ?? 960, 'height' => $image['height'] ?? 960], array_values($images));
@endphp

@if (count($images) > 0)

<div x-data="productGallery({{ count($images) }})" x-on:keydown.right.prevent="next()" x-on:keydown.left.prevent="prev()" x-on:close.capture="show(viewerIndex)" {{ $attributes->class('flex min-w-0 flex-col gap-action') }}>
    <div class="blueprint-lg relative aspect-square">
        <x-store.corner-marks />
        {{-- Without JavaScript the strip still scrolls; with it the thumbnails and arrow keys move the same strip (PWA-27). --}}
        <div x-ref="track" data-gallery-track x-on:scroll.debounce.100ms="scrolled()" tabindex="0" role="group" aria-label="{{ $productName }}" class="flex size-full snap-x snap-mandatory overflow-x-auto overscroll-x-contain focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus">
            @foreach ($images as $i => $image)
                <img src="{{ $image['url'] }}" @if (($image['srcset'] ?? '') !== '') srcset="{{ $image['srcset'] }}" sizes="(min-width: 1024px) 40vw, 100vw" @endif alt="{{ ($image['alt'] ?? '') ?: $productName }}" width="{{ $image['width'] ?? 960 }}" height="{{ $image['height'] ?? 960 }}" @if ($i === 0) fetchpriority="high" @else loading="lazy" @endif decoding="async" class="size-full shrink-0 snap-center object-cover">
            @endforeach
        </div>
        <button type="button" class="tap type-label absolute inset-s-3 bottom-3 inline-flex max-w-3/5 items-center bg-surface px-3 text-text-strong" x-on:click="enlarge()" aria-haspopup="dialog" data-zoom-open>{{ __('wizard_details.zoom') }}</button>
        <p class="type-data absolute inset-e-3 bottom-3 bg-surface px-2 py-1 text-text-strong" aria-live="polite" x-text="counter()">01 / {{ str_pad((string) count($images), 2, '0', STR_PAD_LEFT) }}</p>
    </div>
    <x-store.image-viewer :images="$large" />
    {{-- One picture needs no strip. With more pictures than fit, the last one is cut in half on purpose: it shows that the strip goes on. --}}
    @if (count($images) > 1)
    <ul role="list" class="gallery-thumbs flex gap-title-desc overflow-x-auto overscroll-x-contain" @if (count($images) > 4) data-many @endif>
        @foreach ($images as $i => $image)
            <li>
                <button type="button" class="tap block aspect-square w-16 max-w-full border-2 border-transparent active:state-muted" x-bind:aria-pressed="index === {{ $i }}" x-bind:class="index === {{ $i }} ? 'border-action-primary!' : ''" x-on:click="show({{ $i }})" aria-label="{{ __('store.show_image', ['number' => $i + 1]) }}">
                    <img src="{{ $image['thumb'] ?? $image['url'] }}" alt="" width="64" height="64" loading="lazy" decoding="async" class="size-full object-cover">
                </button>
            </li>
        @endforeach
    </ul>
    @endif
</div>
@endif
