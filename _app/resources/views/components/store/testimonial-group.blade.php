@props(['items', 'title' => null, 'layout' => 'grid', 'level' => 2, 'id' => null])

@php
    $headingId = $id ?? 'testimonials-'.substr(md5((string) $title.count($items)), 0, 8);
    $scroll = $layout === 'scroll';
    $slider = $layout === 'slider';
    $total = count($items);
@endphp

{{-- Several quotations: a grid, a slider on the shared carousel (one quotation per slide, controlled by the visitor), or a row that scrolls sideways by touch, wheel or the arrow keys (the row takes focus). A carousel is not used, so nothing moves by itself. --}}
<section @if ($title !== null) aria-labelledby="{{ $headingId }}" @else aria-label="{{ __('corporate.testimonials') }}" @endif {{ $attributes->class('flex min-w-0 flex-col gap-group') }} data-testimonial-group="{{ $layout }}">
    @if ($title !== null)
        <x-store.title-block :title="$title" :level="$level" :id="$headingId" />
    @endif
    @if ($items === [])
        <x-store.empty-state :title="__('corporate.empty.title')" :description="__('corporate.empty.testimonials')" />
    @elseif ($slider)
        <x-store.carousel :label="$title ?? __('corporate.testimonials')" :count="$total" :dots="true">
            @foreach ($items as $index => $item)
                <div role="group" aria-roledescription="{{ __('media.slide_role') }}" aria-label="{{ __('media.slide_position', ['current' => $index + 1, 'total' => $total]) }}" class="flex w-full shrink-0 snap-start p-1">
                    <x-store.testimonial class="w-full" variant="large" :quote="$item['quote']" :author="$item['author']" :role="$item['role'] ?? null" :avatar="$item['avatar'] ?? null" :rating="$item['rating'] ?? null" />
                </div>
            @endforeach
        </x-store.carousel>
    @else
        <ul role="list" @class(['card-grid grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3' => ! $scroll, 'relative flex snap-x snap-mandatory gap-stack overflow-x-auto pb-2' => $scroll]) @if ($scroll) tabindex="0" aria-label="{{ __('corporate.scroll_sideways') }}" @endif>
            @foreach ($items as $item)
                <li @class(['flex min-w-0', 'w-4/5 shrink-0 snap-start sm:w-2/5' => $scroll])>
                    <x-store.testimonial class="w-full" :framed="$scroll" :quote="$item['quote']" :author="$item['author']" :role="$item['role'] ?? null" :avatar="$item['avatar'] ?? null" :rating="$item['rating'] ?? null" />
                </li>
            @endforeach
        </ul>
    @endif
</section>
