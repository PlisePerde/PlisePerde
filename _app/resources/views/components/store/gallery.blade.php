@props(['images', 'productName', 'badges' => [], 'video' => null, 'topEnd' => null, 'topEndHint' => null])

@php
    $pictures = count($images);
    $total = $pictures + ($video === null ? 0 : 1);
    $large = array_map(static fn (array $image): array => ['url' => $image['url'], 'alt' => ($image['alt'] ?? '') ?: $productName, 'width' => $image['width'] ?? 960, 'height' => $image['height'] ?? 960], array_values($images));
@endphp

@if ($total > 0)

<div x-data="productGallery({{ $total }}, {{ $pictures }})" x-on:keydown.right.prevent="next()" x-on:keydown.left.prevent="prev()" x-on:close.capture="show(viewerIndex)" {{ $attributes->class('flex min-w-0 flex-col gap-action') }}>
    <div class="blueprint-lg relative aspect-square" x-on:pointerenter="zoomPointer($event)" x-on:pointermove="zoomPointer($event)" x-on:pointerleave="zoomStop()" x-on:touchstart="holdStart($event)" x-on:touchmove="holdMove($event)" x-on:touchend="zoomStop()" x-on:touchcancel="zoomStop()" x-on:contextmenu="zooming && $event.preventDefault()">
        <x-store.corner-marks />
        @if ($badges !== [])
        <ul role="list" class="pointer-events-none absolute inset-s-3 top-3 z-(--z-local) flex max-w-3/5 flex-wrap gap-2" data-media-badges>
            @foreach ($badges as $variant => $label)
                <li><x-store.badge :variant="$variant">{{ $label }}</x-store.badge></li>
            @endforeach
        </ul>
        @endif
        @if ($topEnd !== null)
            <div class="absolute inset-e-3 top-3 z-(--z-local)" data-media-top-end>
                <x-store.tooltip id="gallery-top-end-tip" :text="$topEndHint" placement="bottom">
                    <span tabindex="0" class="inline-flex"><x-store.badge variant="made-to-measure">{{ $topEnd }}</x-store.badge></span>
                </x-store.tooltip>
            </div>
        @endif
        {{-- Without JavaScript the strip still scrolls; with it the thumbnails and arrow keys move the same strip (PWA-27). --}}
        <div x-ref="track" data-gallery-track x-on:scroll.debounce.100ms="scrolled()" tabindex="0" role="group" aria-label="{{ $productName }}" class="flex size-full snap-x snap-mandatory overflow-x-auto overscroll-x-contain focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus">
            @foreach ($images as $i => $image)
                <img src="{{ $image['url'] }}" @if (($image['srcset'] ?? '') !== '') srcset="{{ $image['srcset'] }}" sizes="(min-width: 1024px) 40vw, 100vw" @endif alt="{{ ($image['alt'] ?? '') ?: $productName }}" @if (filled(($image['alt'] ?? '') ?: $productName)) title="{{ ($image['alt'] ?? '') ?: $productName }}" @endif width="{{ $image['width'] ?? 960 }}" height="{{ $image['height'] ?? 960 }}" @if ($i === 0) fetchpriority="high" @else loading="lazy" @endif decoding="async" class="size-full shrink-0 snap-center object-cover">
            @endforeach
            @if ($video !== null)
                <div class="relative size-full shrink-0 snap-center bg-scrim" data-gallery-video="{{ $video['kind'] }}" x-data="{ playing: false }" x-effect="if (index !== {{ $pictures }}) { playing = false; $refs.clip?.pause() }">
                    @if ($video['kind'] === 'file')
                        <video x-ref="clip" controls preload="none" playsinline aria-label="{{ __('store.product_video.player', ['name' => $productName]) }}" class="size-full object-contain" src="{{ $video['url'] }}"></video>
                    @else
                        <a href="{{ $video['watch'] }}" target="_blank" rel="noopener" x-show="! playing" x-on:click.prevent="playing = true" class="tap group relative block size-full" data-video-play>
                            <img src="{{ $video['cover'] }}" alt="" width="480" height="360" loading="lazy" decoding="async" class="size-full object-cover">
                            <span class="absolute inset-0 grid place-items-center"><span class="grid size-16 place-items-center bg-surface text-text-strong"><x-store.icon name="play" size="lg" /></span></span>
                            <span class="sr-only">{{ __('store.product_video.play') }}</span>
                        </a>
                        <template x-if="playing">
                            <iframe src="{{ $video['embed'] }}" title="{{ __('store.product_video.player', ['name' => $productName]) }}" allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen referrerpolicy="strict-origin-when-cross-origin" class="size-full border-0"></iframe>
                        </template>
                    @endif
                </div>
            @endif
        </div>
        <div x-ref="zoomLayer" x-show="zooming" x-cloak data-gallery-zoom class="pointer-events-none absolute inset-0 overflow-hidden bg-surface" aria-hidden="true">
            <img x-ref="zoomImage" alt="" width="1000" height="1000" decoding="async" class="size-full object-cover">
        </div>
        <button type="button" class="type-data touch-manipulation absolute inset-s-3 bottom-3 inline-flex max-w-3/5 items-center gap-1.5 bg-surface px-2 py-1 text-text-strong" x-show="index < pictures" x-on:click="enlarge()" aria-haspopup="dialog" data-zoom-open><x-store.icon name="magnifying-glass-plus" size="sm" />{{ __('wizard_details.zoom') }}</button>
        <p class="type-data absolute inset-e-3 bottom-3 bg-surface px-2 py-1 text-text-strong" aria-live="polite" x-text="counter()">01 / {{ str_pad((string) $total, 2, '0', STR_PAD_LEFT) }}</p>
    </div>
    <x-store.image-viewer :images="$large" />
    {{-- One picture needs no strip. With more pictures than fit, the last one is cut in half on purpose: it shows that the strip goes on. --}}
    @if ($total > 1)
    <div class="mt-2 flex min-w-0 items-center gap-title-desc" data-gallery-strip>
        <x-store.icon-button variant="outline" icon="chevron-left" :label="__('media.previous_image')" x-on:click="prev()" class="rtl:rotate-180" :tall="true" data-gallery-prev />
        <ul x-ref="thumbs" role="list" @class(['gallery-thumbs flex min-w-0 gap-title-desc overflow-x-auto overscroll-x-contain py-1', 'mx-auto w-fit max-w-full' => $total <= 4, 'flex-1 justify-center-safe' => count($images) > 4]) @if (count($images) > 4) data-many @endif>
            @foreach ($images as $i => $image)
                <li>
                    <button type="button" class="tap block size-16 max-w-full overflow-hidden border-2 border-transparent aria-pressed:border-action-primary! active:state-muted" x-bind:aria-pressed="index === {{ $i }}" x-on:click="show({{ $i }})" aria-label="{{ __('store.show_image', ['number' => $i + 1]) }}">
                        <img src="{{ $image['thumb'] ?? $image['url'] }}" alt="" width="64" height="64" loading="lazy" decoding="async" class="size-full bg-surface-muted object-contain">
                    </button>
                </li>
            @endforeach
            @if ($video !== null)
                <li>
                    <button type="button" class="tap relative block size-16 max-w-full overflow-hidden border-2 border-transparent aria-pressed:border-action-primary! active:state-muted" x-bind:aria-pressed="index === {{ $pictures }}" x-on:click="show({{ $pictures }})" aria-label="{{ __('store.product_video.slide') }}" data-gallery-video-thumb>
                        @if ($video['cover'] !== null)
                            <img src="{{ $video['cover'] }}" alt="" width="64" height="64" loading="lazy" decoding="async" class="size-full bg-surface-muted object-cover">
                        @else
                            <span class="block size-full bg-scrim"></span>
                        @endif
                        <span class="absolute inset-0 grid place-items-center"><span class="grid size-6 place-items-center bg-surface text-text-strong"><x-store.icon name="play" size="sm" /></span></span>
                    </button>
                </li>
            @endif
        </ul>
        <x-store.icon-button variant="outline" icon="chevron-right" :label="__('media.next_image')" x-on:click="next()" class="rtl:rotate-180" :tall="true" data-gallery-next />
    </div>
    @endif
</div>
@endif
