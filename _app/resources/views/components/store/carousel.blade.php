@props(['label', 'slides' => [], 'count' => null, 'autoplay' => false, 'interval' => null, 'dots' => true])

@php
    $total = $slides !== [] ? count($slides) : (int) $count;
    $config = [
        'autoplay' => (bool) $autoplay,
        'interval' => (int) ($interval ?? config('media.carousel_interval_ms')),
        'labels' => [
            'slide' => __('media.slide_role'),
            'position' => __('media.slide_position', ['current' => ':current', 'total' => ':total']),
            'pause' => __('media.pause_autoplay'),
            'start' => __('media.start_autoplay'),
        ],
    ];
@endphp

{{-- A strip of slides on native scroll-snap (design-system.md §8). Without a script it still scrolls and swipes; with it the buttons, dots and arrow keys move the same strip. Pass slides, or put the slides in the slot and give their number as count. --}}
<section aria-roledescription="{{ __('media.carousel_role') }}" aria-label="{{ $label }}" x-data="storeCarousel(@js($config))" x-on:keydown="key" x-on:mouseenter="hold" x-on:mouseleave="release" x-on:focusin="hold" x-on:focusout="release" {{ $attributes->class('flex flex-col gap-3') }} data-carousel>
    <div x-ref="track" x-on:scroll.debounce.100ms="scrolled" x-bind:aria-live="live" tabindex="0" role="group" aria-label="{{ $label }}" class="relative flex overflow-x-auto focus-visible:focus-ring-inset" data-carousel-track>
        @foreach ($slides as $i => $slide)
            <div role="group" aria-roledescription="{{ __('media.slide_role') }}" aria-label="{{ __('media.slide_position', ['current' => $i + 1, 'total' => $total]) }}" class="flex flex-col gap-2">
                <figure class="contents">
                <img src="{{ $slide['url'] }}" alt="{{ $slide['alt'] ?? '' }}" @if (filled($slide['alt'] ?? '')) title="{{ $slide['alt'] ?? '' }}" @endif width="{{ $slide['width'] ?? 960 }}" height="{{ $slide['height'] ?? 540 }}" @if ($i > 0) loading="lazy" @endif decoding="async" class="h-auto w-full object-cover">
                @isset($slide['caption'])
                    <figcaption class="type-body break-words">{{ $slide['caption'] }}</figcaption>
                @endisset
                </figure>
            </div>
        @endforeach
        {{ $slot }}
    </div>
    <div class="flex items-center justify-between gap-2" data-carousel-controls>
        <x-store.icon-button variant="outline" :label="__('media.previous_slide')" x-on:click="prev" x-bind:disabled="atStart"><x-store.icon name="chevron-left" class="rtl:rotate-180" /></x-store.icon-button>
        <div class="flex min-w-0 items-center justify-center">
            @if ($autoplay)
                <x-store.icon-button :label="__('media.pause_autoplay')" x-bind:aria-label="toggleLabel" x-on:click="toggle" data-carousel-pause>
                    <x-store.icon name="pause" x-show="playing" />
                    <x-store.icon name="play" x-show="! playing" x-cloak />
                </x-store.icon-button>
            @endif
            @if ($dots && $total > 1)
                <ul role="list" class="flex flex-wrap items-center justify-center" aria-label="{{ __('media.slides_nav') }}">
                    @for ($i = 0; $i < $total; $i++)
                        <li>
                            <button type="button" class="tap inline-flex min-w-11 items-center justify-center focus-visible:outline-2 focus-visible:outline-focus" aria-label="{{ __('media.go_to_slide', ['number' => $i + 1]) }}" @if ($i === 0) aria-current="true" @endif x-bind:aria-current="markFor({{ $i }})" x-on:click="go({{ $i }})" data-carousel-dot><span class="block size-2.5" data-carousel-mark></span></button>
                        </li>
                    @endfor
                </ul>
            @endif
        </div>
        <x-store.icon-button variant="outline" :label="__('media.next_slide')" x-on:click="next" x-bind:disabled="atEnd"><x-store.icon name="chevron-right" class="rtl:rotate-180" /></x-store.icon-button>
    </div>
</section>
