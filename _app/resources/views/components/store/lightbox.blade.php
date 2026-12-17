@props(['images', 'label' => null, 'variant' => 'grid'])

@php
    $images = array_values($images);
    $total = count($images);
    $config = [
        'count' => $total,
        'labels' => [
            'counter' => __('media.image_counter', ['current' => ':current', 'total' => ':total']),
            'zoomIn' => __('media.zoom_in'),
            'zoomOut' => __('media.zoom_out'),
        ],
    ];
    // "strip": small fixed thumbnails in one wrapping row, for pictures that sit beside text (a review) rather than fill a column.
    $strip = $variant === 'strip';
    $name = static fn (array $image, int $i): string => ($image['alt'] ?? '') !== '' ? $image['alt'] : __('media.image_fallback', ['number' => $i + 1]);
@endphp

@if ($total > 0)
    {{-- Thumbnails that open a full-screen viewer in a native dialog (design-system.md §8): previous and next, zoom, a counter and the caption. The dialog traps focus, closes on Escape and returns focus to the thumbnail. --}}
    <div x-data="storeLightbox(@js($config))" {{ $attributes }} data-lightbox>
        {{-- A caller may lay the thumbnails out itself (the gallery page mosaic, spec 095); each of its buttons calls open(index). Without that slot the thumbnails keep the grid or strip below. --}}
        @if (isset($thumbs) && $thumbs->isNotEmpty())
            {{ $thumbs }}
        @else
            <ul role="list" @if ($label !== null) aria-label="{{ $label }}" @endif @class(['flex flex-wrap gap-2' => $strip, 'grid grid-cols-3 gap-2 sm:grid-cols-4' => ! $strip])>
                @foreach ($images as $i => $image)
                    <li>
                        <button type="button" @class(['tap block aspect-square border border-border active:opacity-70', 'size-20 cursor-zoom-in hover:border-border-strong' => $strip, 'w-full' => ! $strip]) aria-haspopup="dialog" aria-label="{{ __('media.open_image', ['name' => $name($image, $i)]) }}" x-on:click="open({{ $i }})">
                            <img src="{{ $image['thumb'] ?? $image['url'] }}" alt="" width="160" height="160" loading="lazy" decoding="async" class="size-full object-cover">
                        </button>
                    </li>
                @endforeach
            </ul>
        @endif
        <dialog x-ref="dialog" aria-label="{{ __('media.viewer_label') }}" x-on:keydown="key" x-on:close="closed" x-on:click.self="close" class="m-auto h-(--sheet-max-height) w-(--viewer-width) max-w-none border border-border-subtle bg-surface p-0 backdrop:bg-(color:--dialog-backdrop-strong)">
            <div class="flex h-full flex-col">
                <div class="flex items-center justify-between gap-2 border-b border-border ps-4 pe-1">
                    <p class="type-data min-w-0" aria-live="polite" x-text="counter">1 / {{ $total }}</p>
                    <div class="flex">
                        <x-store.icon-button icon="magnifying-glass-plus" :label="__('media.zoom_in')" x-bind:aria-label="zoomLabel" x-on:click="toggleZoom" />
                        <x-store.icon-button icon="x-mark" :label="__('store.close')" x-on:click="close" />
                    </div>
                </div>
                <div class="min-h-0 flex-1 bg-surface-muted" x-bind:data-zoomed="zoomAttribute" data-lightbox-stage>
                    @foreach ($images as $i => $image)
                        <figure class="m-0 size-full" x-show="shown({{ $i }})">
                            <img src="{{ $image['url'] }}" @if (($image['srcset'] ?? '') !== '') srcset="{{ $image['srcset'] }}" sizes="96vw" @endif alt="{{ $image['alt'] ?? '' }}" @if (filled($image['alt'] ?? '')) title="{{ $image['alt'] ?? '' }}" @endif width="{{ $image['width'] ?? 1200 }}" height="{{ $image['height'] ?? 800 }}" loading="lazy" decoding="async">
                        </figure>
                    @endforeach
                </div>
                <div class="flex items-center justify-between gap-2 border-t border-border">
                    <x-store.icon-button :label="__('media.previous_image')" x-on:click="prev"><x-store.icon name="chevron-left" class="rtl:rotate-180" /></x-store.icon-button>
                    <div class="type-body max-h-24 min-w-0 flex-1 overflow-auto break-words px-2 text-center">
                        @foreach ($images as $i => $image)
                            @isset($image['caption'])
                                <p x-show="shown({{ $i }})" @if ($i > 0) x-cloak @endif>{{ $image['caption'] }}</p>
                            @endisset
                        @endforeach
                    </div>
                    <x-store.icon-button :label="__('media.next_image')" x-on:click="next"><x-store.icon name="chevron-right" class="rtl:rotate-180" /></x-store.icon-button>
                </div>
            </div>
        </dialog>
    </div>
@endif
