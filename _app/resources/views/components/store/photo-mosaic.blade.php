@props(['images', 'name', 'flip' => false, 'eager' => false])

@php
    // The photos of one gallery group (spec 095, design.md): the first is a 2x2 feature tile (on the end side when $flip), the rest are
    // squares, and the frames come from PhotoMosaicLayout so no row ends in a hole: 2 columns on a phone, 3 from md, 4 from lg.
    $images = array_values($images);
    $total = count($images);
    $alt = static fn (\App\Data\Media\ResponsiveImage $image): string => $image->alt !== '' ? $image->alt : $name;
    $viewer = array_map(static fn (\App\Data\Media\ResponsiveImage $image): array => ['url' => $image->url, 'srcset' => $image->srcset, 'thumb' => $image->thumb, 'alt' => $alt($image), 'caption' => $alt($image), 'width' => $image->width, 'height' => $image->height], $images);
    $tiles = app(\App\Services\Store\PhotoMosaicLayout::class)->tiles($total, (bool) $flip);
@endphp

<x-store.lightbox :images="$viewer" :label="$name" {{ $attributes }}>
    <x-slot:thumbs>
        <ul role="list" aria-label="{{ $name }}" class="grid grid-flow-dense grid-cols-2 gap-(--spacing-grid-gap) md:grid-cols-3 lg:grid-cols-4" data-photo-mosaic>
            @foreach ($images as $i => $image)
                <li class="relative min-w-0 {{ $tiles[$i]['class'] }}">
                    <button type="button" class="mosaic-tile" aria-haspopup="dialog" aria-label="{{ __('media.open_image', ['name' => $alt($image)]) }}" x-on:click="open({{ $i }})">
                        <img src="{{ $image->thumb }}" srcset="{{ $image->srcset }}" sizes="{{ $tiles[$i]['sizes'] }}" alt="{{ $alt($image) }}" width="{{ $image->width }}" height="{{ $image->height }}" @if ($eager && $i === 0) fetchpriority="high" @else loading="lazy" @endif decoding="async">
                        <span aria-hidden="true" class="mosaic-zoom"><x-store.icon name="magnifying-glass-plus" size="sm" /></span>
                    </button>
                    @if ($i === 0)
                        <x-store.corner-marks />
                    @endif
                </li>
            @endforeach
        </ul>
    </x-slot:thumbs>
</x-store.lightbox>
