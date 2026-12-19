@php
    $icons = ['founded' => 'calendar-days', 'place' => 'map-pin', 'hours' => 'clock', 'phone' => 'phone'];
@endphp
{{-- The about section (ADR-0853, DS-45z10): the heading row of the questions, then the split hairline panel of the reviews: the brand's words and the way to the about page on the left, the shop's facts on the right, each with its icon tile; a fact that leads somewhere is one link with the arrow tile. The words are the block's, every fact is read from the settings. --}}
<section class="section-space-top min-w-0" aria-labelledby="home-about-title" data-home-about>
    <div class="flex min-w-0 flex-col gap-title-desc pb-group lg:flex-row lg:items-center lg:justify-between lg:gap-x-section">
        <x-store.measured-heading id="home-about-title" :title="$block['title']" />
        @if ($block['since'] !== null)
            <p class="type-caption flex shrink-0 items-center gap-1.5"><x-store.icon name="calendar-days" size="sm" />{{ __('about_page.years', ['count' => $block['years']]) }}</p>
        @endif
    </div>
    <div @class(['grid min-w-0 grid-cols-1 gap-px border border-border-subtle bg-border-subtle', 'lg:grid-cols-2' => $block['facts'] !== []])>
        <div class="flex min-w-0 flex-col gap-group bg-surface p-card lg:p-panel">
            @if ($block['subtitle'] !== null)
                <h3 class="type-page-title text-balance break-words">{{ $block['subtitle'] }}</h3>
            @endif
            <div class="type-prose flex max-w-(--container-prose) flex-col gap-stack text-pretty break-words">
                @foreach ($block['paragraphs'] as $paragraph)
                    <p>{{ $paragraph }}</p>
                @endforeach
            </div>
            @if ($block['link'] !== null)
                <x-store.button :href="$block['link']['url']" size="lg" class="w-full justify-between sm:w-auto sm:min-w-72 sm:self-start lg:mt-auto" data-about-link>
                    <span>{{ $block['link']['label'] }}</span>
                    <x-store.icon name="arrow-right" size="sm" class="rtl:rotate-180" />
                </x-store.button>
            @endif
        </div>
        @if ($block['facts'] !== [])
            <dl class="flex min-w-0 flex-col divide-y divide-border-subtle bg-surface px-card lg:px-panel" data-about-facts>
                @foreach ($block['facts'] as $fact)
                    <div class="group/fact relative flex min-w-0 flex-auto flex-col justify-center gap-title-desc-tight py-stack ps-15" data-about-fact="{{ $fact['key'] }}">
                        <dt class="type-caption">
                            <span class="absolute start-0 top-1/2 grid size-11 -translate-y-1/2 place-items-center border border-border text-action-primary" aria-hidden="true"><x-store.icon :name="$icons[$fact['key']]" /></span>
                            {{ $fact['label'] }}
                        </dt>
                        <dd class="type-label min-w-0 text-text-strong wrap-anywhere">
                            @if ($fact['href'] !== null)
                                <a href="{{ $fact['href'] }}" class="block pe-12 after:absolute after:inset-0 focus-visible:outline-none focus-visible:after:focus-ring-inset" @if ($fact['key'] === 'place') target="_blank" rel="noopener" @endif>
                                    @if ($fact['key'] === 'phone')<bdi dir="ltr">{{ implode(' ', $fact['lines']) }}</bdi>@else{{ implode(' ', $fact['lines']) }}@endif
                                    <span aria-hidden="true" class="absolute end-0 top-1/2 grid size-8 -translate-y-1/2 place-items-center border border-border-strong group-hover/fact:bg-surface-inverse group-hover/fact:text-text-inverse"><x-store.icon name="arrow-right" size="sm" class="rtl:rotate-180" /></span>
                                </a>
                            @elseif ($fact['key'] === 'hours')
                                @foreach ($fact['lines'] as $line)
                                    @php($parts = explode(': ', $line, 2))
                                    <span class="flex justify-between gap-x-stack"><span>{{ $parts[0] }}</span> <span class="shrink-0 tabular-nums">{{ $parts[1] ?? '' }}</span></span>
                                @endforeach
                            @else
                                {{ implode(' ', $fact['lines']) }}
                            @endif
                        </dd>
                    </div>
                @endforeach
            </dl>
        @endif
    </div>
</section>
