@props(['slider', 'lead' => true])

@php
    $slides = $slider['slides'];
    $total = count($slides);
    $many = $total > 1;
    $rotates = $many && $slider['autoplay'];
    $config = [
        'rotate' => $rotates,
        'interval' => $slider['interval'],
    ];
@endphp

{{-- The slider that opens the home page (spec 065 D): a strip on native scroll-snap that swipes without a script. The picture (or the campaign video) fills the slide and the words lie over it; a slide without one shows the blueprint ground. The arrows and dots lie over the slides. With lead the first slide carries the page heading. --}}
<section
    aria-label="{{ __('home_slider.label') }}"
    data-hero-slider="{{ $many ? 'many' : 'single' }}"
    @if ($many)
        aria-roledescription="{{ __('media.carousel_role') }}"
        x-data="storeHeroSlider(@js($config))"
        x-on:keydown="key"
        x-on:pointerenter="pointerIn"
        x-on:pointerleave="pointerOut"
        x-on:focusin="focusIn"
        x-on:focusout="focusOut"
        x-on:touchstart.passive="touchStart"
        x-on:touchend.passive="touchEnd"
        x-on:touchcancel.passive="touchEnd"
        x-on:play.capture="mediaStarted"
        x-on:pause.capture="mediaStopped"
    @endif
    {{ $attributes->class('relative min-w-0 border-b border-border bg-surface') }}
>
    <div class="home-slider-track" data-hero-slider-track @if ($many) x-ref="track" x-bind:aria-live="live" x-on:scroll.debounce.120ms="scrolled" tabindex="0" role="group" aria-label="{{ __('media.slides_nav') }}" @endif>
        @foreach ($slides as $index => $slide)
            @php
                $pictured = $slide['video'] !== null || $slide['image'] !== null;
                $heading = $lead && $index === 0 ? 'h1' : 'h2';
            @endphp
            <div @class(['home-slide', 'blueprint-lg' => ! $pictured]) @if ($pictured) data-pictured @if ($slide['video'] !== null) data-video @endif @endif @if ($many) role="group" aria-roledescription="{{ __('media.slide_role') }}" aria-label="{{ __('media.slide_position', ['current' => $index + 1, 'total' => $total]) }}" @endif data-hero-slide>
                @if ($pictured)
                    <div class="home-slide-media blueprint">
                        @if ($slide['video'] !== null)
                            {{-- Nothing moves until the visitor presses play (WCAG 2.2.2); the campaign picture stands in until then. --}}
                            <video class="absolute inset-0 size-full object-cover" controls muted loop playsinline preload="none" @if ($slide['image']) poster="{{ $slide['image']->url }}" @endif aria-label="{{ $slide['alt'] }}" data-campaign-video>
                                <source src="{{ $slide['video'] }}">
                            </video>
                        @else
                            <picture>
                                @if ($slide['mobile'] !== null)
                                    <source media="(max-width: 47.999rem)" srcset="{{ $slide['mobile']->srcset !== '' ? $slide['mobile']->srcset : $slide['mobile']->url }}" @if ($slide['mobile']->srcset !== '') sizes="100vw" @endif width="{{ $slide['mobile']->width }}" height="{{ $slide['mobile']->height }}">
                                @endif
                                <img src="{{ $slide['image']->url }}" @if ($slide['image']->srcset !== '') srcset="{{ $slide['image']->srcset }}" sizes="100vw" @endif alt="{{ $slide['alt'] }}" @if (filled($slide['alt'])) title="{{ $slide['alt'] }}" @endif width="{{ $slide['image']->width }}" height="{{ $slide['image']->height }}" @if ($index === 0) fetchpriority="high" @else loading="lazy" @endif decoding="async" class="absolute inset-0 size-full object-cover">
                            </picture>
                        @endif
                    </div>
                @endif
                <div class="home-slide-content">
                    <div class="flex min-w-0 flex-col gap-title-desc">
                        @if ($slide['eyebrow'] !== null)
                            <p class="type-eyebrow flex min-w-0 items-center gap-2"><span aria-hidden="true" class="block size-2 shrink-0 bg-action-primary"></span><span class="min-w-0">{{ $slide['eyebrow'] }}</span></p>
                        @endif
                        <{{ $heading }} class="type-display max-w-full text-balance break-words">{{ $slide['title'] }}</{{ $heading }}>
                        @if ($slide['text'] !== null)
                            <p class="type-description max-w-prose">{{ $slide['text'] }}</p>
                        @endif
                    </div>
                    @if ($slide['buttons'] !== [])
                        <div class="flex min-w-0 flex-wrap gap-action" data-hero-slide-actions>
                            @foreach ($slide['buttons'] as $position => $button)
                                <x-store.button :variant="$position === 0 ? 'primary' : 'secondary'" :href="$button['url']" :data-banner-click="$button['banner']">{{ $button['label'] }}</x-store.button>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
    @if ($many)
        {{-- The arrows and the dots lie over the slider and show while a pointer is on it or the keyboard is inside; on a touch screen the dots stay and the strip is swiped. A pointer resting on the slider also holds the rotation. --}}
        <div role="group" aria-label="{{ __('home_slider.controls') }}" class="home-slider-overlay" data-hero-slider-controls>
            <button type="button" class="home-slider-arrow home-slider-arrow-previous" aria-label="{{ __('media.previous_slide') }}" x-on:click="previous" data-hero-slider-previous><x-store.icon name="chevron-left" class="rtl:rotate-180" /></button>
            <button type="button" class="home-slider-arrow home-slider-arrow-next" aria-label="{{ __('media.next_slide') }}" x-on:click="next" data-hero-slider-next><x-store.icon name="chevron-right" class="rtl:rotate-180" /></button>
            <ul role="list" class="home-slider-dots" aria-label="{{ __('media.slides_nav') }}">
                @foreach ($slides as $index => $slide)
                    <li class="flex">
                        <button type="button" class="home-slider-dot" aria-label="{{ __('media.go_to_slide', ['number' => $index + 1]) }}" @if ($index === 0) aria-current="true" @endif x-bind:aria-current="markFor({{ $index }})" x-on:click="go({{ $index }})" data-hero-slider-dot><span aria-hidden="true" class="home-slider-mark"></span></button>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
</section>
