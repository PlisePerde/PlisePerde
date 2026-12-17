@props(['photos', 'label', 'allUrl' => null, 'allLabel' => null])

@php
    // A two-row strip of photos that scrolls sideways (spec 095, "Ana sayfa galeri bölümü"): large 2x2 squares and pairs of small
    // squares take turns, so every column stays square and the strip reads as one even band. A lone small square at the end would leave
    // a hole under it, so it becomes a large one. A column is never narrower than its share (38%, 21%, 12%); a strip too short to
    // scroll widens its columns to fill the band instead of leaving an empty end.
    $photos = array_values($photos);
    $total = count($photos);
    $large = static fn (int $i): bool => $i % 3 === 0 || ($i === $total - 1 && $total % 3 === 2);
    // A column starts at every large square and at the upper one of a pair: the strip snaps there and the arrows step there.
    $starts = static fn (int $i): bool => $i % 3 !== 2;
    $columns = count(array_filter(range(0, max(0, $total - 1)), $starts));
    $alt = static fn (array $photo): string => $photo['image']->alt !== '' ? $photo['image']->alt : $photo['group'];
    $viewer = array_map(static fn (array $photo): array => ['url' => $photo['image']->url, 'srcset' => $photo['image']->srcset, 'thumb' => $photo['image']->thumb, 'alt' => $alt($photo), 'caption' => $alt($photo), 'width' => $photo['image']->width, 'height' => $photo['image']->height], $photos);
@endphp

{{-- The strip's own state (storeRail) sits inside the viewer's and has an "index" too, so a tile asks the viewer to open by an event the viewer answers in its own scope. --}}
<x-store.lightbox :images="$viewer" :label="$label" x-on:photo-rail-open="open($event.detail)" {{ $attributes }}>
    <x-slot:thumbs>
        <div class="flex min-w-0 flex-col gap-group" x-data="storeRail" x-on:resize.window.debounce.150ms="measure">
            <ul role="list" aria-label="{{ $label }}" class="grid min-w-0 auto-cols-[minmax(38%,1fr)] grid-flow-col grid-rows-2 gap-(--spacing-grid-gap) overflow-x-auto overscroll-x-contain snap-x snap-mandatory [scrollbar-width:none] md:auto-cols-[minmax(21%,1fr)] lg:auto-cols-[minmax(12%,1fr)] [&::-webkit-scrollbar]:hidden" x-ref="track" x-on:scroll.passive="scrolled" data-photo-rail>
                @foreach ($photos as $i => $photo)
                    <li @class(['relative aspect-square min-w-0', 'col-span-2 row-span-2' => $large($i), 'snap-start' => $starts($i)]) @if ($starts($i)) data-rail-tile @endif>
                        <button type="button" class="group/tile mosaic-tile" aria-haspopup="dialog" aria-label="{{ __('media.open_image', ['name' => $alt($photo)]) }}" x-on:click="$dispatch('photo-rail-open', {{ $i }})" data-home-gallery-photo>
                            <img src="{{ $photo['image']->thumb }}" srcset="{{ $photo['image']->srcset }}" sizes="{{ $large($i) ? '(min-width: 1024px) 25vw, (min-width: 768px) 43vw, 77vw' : '(min-width: 1024px) 13vw, (min-width: 768px) 21vw, 38vw' }}" alt="{{ $alt($photo) }}" width="{{ $photo['image']->width }}" height="{{ $photo['image']->height }}" loading="lazy" decoding="async">
                            {{-- The group's name: always on a large square, which shows a different group each round; on a small one only on hover or focus, where it would crowd the photo. --}}
                            <span @class(['type-eyebrow absolute start-3 top-3 max-w-[calc(100%-1.5rem)] truncate bg-surface-inverse px-2 py-1 text-text-inverse', 'opacity-0 transition-opacity duration-(--duration-base) group-hover/tile:opacity-100 group-focus-visible/tile:opacity-100' => ! $large($i)])>{{ $photo['group'] }}</span>
                            <span aria-hidden="true" class="mosaic-zoom"><x-store.icon name="magnifying-glass-plus" size="sm" /></span>
                        </button>
                    </li>
                @endforeach
            </ul>

            <div class="flex min-w-0 flex-col gap-stack md:flex-row md:items-center md:justify-between md:gap-group">
                {{-- Arrows and position marks only while the strip is wider than its box; without the script the strip still scrolls by hand. --}}
                <div class="flex min-w-0 items-center gap-3" x-show="scrollable" x-cloak data-rail-controls>
                    <x-store.icon-button variant="outline" :label="__('media.previous_image')" class="max-md:hidden" x-on:click="previous" x-bind:disabled="atStart"><x-store.icon name="chevron-left" class="rtl:rotate-180" /></x-store.icon-button>
                    <x-store.icon-button variant="outline" :label="__('media.next_image')" class="max-md:hidden" x-on:click="next" x-bind:disabled="atEnd"><x-store.icon name="chevron-right" class="rtl:rotate-180" /></x-store.icon-button>
                    <span aria-hidden="true" class="flex min-w-0 flex-1 items-center gap-1 md:w-40 md:flex-none">
                        @for ($column = 0; $column < $columns; $column++)
                            <span class="h-0.5 min-w-2 flex-1 bg-border-strong transition-colors duration-(--duration-base) data-[current=true]:bg-text-strong" x-show="{{ $column }} < stops" x-bind:data-current="stopFor({{ $column }})"></span>
                        @endfor
                    </span>
                </div>
                @if ($allUrl !== null)
                    <x-store.link :href="$allUrl" class="tap store-button store-button-primary store-button-lg min-h-control-lg w-full justify-between text-sm md:ms-auto md:w-auto md:min-w-72" data-home-cta="gallery-all">{{ $allLabel }}<x-store.icon name="arrow-right" size="sm" /></x-store.link>
                @endif
            </div>
        </div>
    </x-slot:thumbs>
</x-store.lightbox>
