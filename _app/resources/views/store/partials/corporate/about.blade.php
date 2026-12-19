@php
    $word = static fn (string $key): string => (string) __('about_page.'.$key);
    $story = \App\Services\Content\AboutStory::of($blocks);
    $number = static fn (int $index): string => str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT);
    $chapterCount = count($story['chapters']);
@endphp

{{-- The About page (ADR-0854, DS-45z11), drawn in the brand's own language: a pleated edge joins the statement to the opening picture, dimension lines measure the years and number the parts, the company's data is a maker's plate. Words and pictures are the page's own blocks (AboutStory); every fact comes from AboutSheet. --}}
<div class="flex min-w-0 flex-col" data-about-page>
    <header class="about-hero full-bleed" data-page-header data-page-title="{{ $title }}" data-about-hero>
        <div class="about-hero-panel on-inverse">
            <x-store.breadcrumb :items="$breadcrumbs" class="type-caption" />
            <div class="flex min-w-0 flex-col gap-group">
                <h1 class="type-eyebrow flex items-center gap-2"><span aria-hidden="true" class="size-2 shrink-0 bg-action-primary"></span>{{ $title }}</h1>
                <p class="type-display text-balance" data-about-statement>
                    @foreach (preg_split('/(?<=\.)\s+/u', $word('statement')) ?: [] as $sentence)
                        <span class="block">{{ $sentence }} </span>
                    @endforeach
                </p>
                <p class="type-prose max-w-md text-pretty">{{ $word('lead') }}</p>
            </div>
            <div class="flex min-w-0 flex-col gap-action sm:flex-row sm:flex-wrap">
                @if ($about['models'] !== null)
                    <x-store.button :href="$about['models']" size="lg" data-about-cta="models">
                        <span>{{ __('store.features_page.cta_models') }}</span>
                        <x-store.icon name="arrow-right" size="sm" />
                    </x-store.button>
                @endif
                <x-store.button href="#about-visit" variant="ghost-inverse" size="lg" data-about-cta="visit">{{ $word('visit_title') }}</x-store.button>
            </div>
        </div>
        @if ($story['opening'] !== null)
            <div class="about-hero-picture">
                <x-store.responsive-image :image="$story['opening']['image']" :alt="$story['opening']['alt']" sizes="(min-width: 64rem) 58vw, 100vw" loading="eager" fetchpriority="high" class="size-full object-cover" />
            </div>
        @endif
    </header>

    <section class="container-page section-space" aria-labelledby="about-figures-title" data-about-figures>
        <h2 id="about-figures-title" class="sr-only">{{ $word('figures_title') }}</h2>
        @if ($about['since'] !== null)
            <div class="about-years" data-about-since>
                <span class="type-section-title tabular-nums">{{ $about['since'] }}</span>
                <x-store.dimension-line :label="__('about_page.years', ['count' => $about['years']])" class="flex-1" />
                <span class="type-section-title tabular-nums">{{ $about['since'] + $about['years'] }}</span>
            </div>
        @endif
        <dl class="about-figures">
            @foreach ($about['figures'] as $figure)
                <div class="about-figure" data-about-figure>
                    <dt class="type-label text-text-muted">{{ $figure['label'] }}</dt>
                    <dd class="type-display tabular-nums">{{ $figure['value'] }}</dd>
                </div>
            @endforeach
        </dl>
    </section>

    @foreach ($story['chapters'] as $index => $chapter)
        <section class="container-page section-space-bottom" @if ($chapter['title'] !== null) aria-labelledby="about-chapter-{{ $index + 1 }}" @endif data-about-chapter>
            <div @class(['about-chapter', 'about-chapter-flipped' => $index % 2 === 1, 'about-chapter-plain' => $chapter['picture'] === null])>
                @if ($chapter['picture'] !== null)
                    <figure class="about-chapter-picture">
                        <x-store.responsive-image :image="$chapter['picture']['image']" :alt="$chapter['picture']['alt']" sizes="(min-width: 64rem) 56vw, 100vw" loading="lazy" class="size-full object-cover" />
                    </figure>
                @endif
                <div class="about-chapter-words">
                    <x-store.dimension-line :label="$number($index).' / '.$number($chapterCount - 1)" />
                    @if ($chapter['title'] !== null)
                        <h2 id="about-chapter-{{ $index + 1 }}" class="type-display text-balance">{{ $chapter['title'] }}</h2>
                    @endif
                    <x-store.content-blocks :blocks="$chapter['blocks']" :level="2" :base="3" class="type-prose" />
                </div>
            </div>
        </section>
    @endforeach

    @if ($story['steps'] !== [])
        <section class="full-bleed border-y border-border bg-surface-muted py-section" aria-labelledby="about-steps-title" data-about-steps>
            <div class="container-page flex min-w-0 flex-col gap-group">
                <x-store.measured-heading id="about-steps-title" :title="$word('steps_title')" :intro="$word('steps_intro')" />
                <ol class="about-steps" role="list" tabindex="0" aria-labelledby="about-steps-title">
                    @foreach ($story['steps'] as $index => $step)
                        <li class="about-step" data-about-step>
                            <x-store.dimension-line :label="$number($index)" />
                            <div class="about-step-picture">
                                <x-store.responsive-image :image="$step['image']" :alt="$step['alt']" sizes="(min-width: 48rem) 33vw, 80vw" loading="lazy" class="size-full object-cover" />
                            </div>
                            @isset($step['title'])
                                <h3 class="type-display">{{ $step['title'] }}</h3>
                            @endisset
                            <x-store.prose class="type-prose">{{ \App\Services\Content\RichText::render($step['text']) }}</x-store.prose>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>
    @endif

    <section class="container-page section-space" aria-label="{{ $word('sheet_title') }}" data-about-proof>
        <div @class(['about-proof', 'about-proof-plain' => $story['proof'] === []])>
            @if ($story['proof'] !== [])
                <div class="flex min-w-0 flex-col justify-center gap-section">
                    @foreach ($story['proof'] as $chapter)
                        <div class="flex min-w-0 flex-col gap-group">
                            @if ($chapter['title'] !== null)
                                <h2 class="type-display text-balance">{{ $chapter['title'] }}</h2>
                            @endif
                            <x-store.content-blocks :blocks="$chapter['blocks']" :level="2" :base="3" class="type-prose" />
                        </div>
                    @endforeach
                </div>
            @endif
            <div class="about-plate on-inverse" data-about-sheet>
                <span aria-hidden="true" class="about-plate-rivets"></span>
                <p class="about-plate-head"><span class="type-display">{{ $about['sheet'][0]['lines'][0] ?? '' }}</span><span class="type-eyebrow">{{ $word('sheet_title') }}</span></p>
                <dl class="about-plate-rows">
                    @foreach (array_slice($about['sheet'], 1) as $row)
                        <div class="about-plate-row">
                            <dt class="type-caption text-text-muted">{{ $row['label'] }}</dt>
                            <dd class="min-w-0 font-medium wrap-anywhere">
                                @foreach ($row['lines'] as $line)
                                    @if ($row['href'] !== null)
                                        <x-store.link :href="$row['href']" :mark="false" class="tap inline-flex items-center">{{ $line }}</x-store.link>
                                    @else
                                        {{ $line }}
                                    @endif
                                @endforeach
                            </dd>
                        </div>
                    @endforeach
                </dl>
            </div>
        </div>
    </section>

    @if ($about['promises'] !== [])
        <section class="container-page section-space-bottom" aria-labelledby="about-promises-title" data-about-promises>
            <div class="flex min-w-0 flex-col gap-group">
                <x-store.measured-heading id="about-promises-title" :title="$word('promises_title')" :intro="$word('promises_intro')" />
                <ol class="about-ledger" role="list">
                    @foreach ($about['promises'] as $index => $promise)
                        <li>
                            <a href="{{ $promise['url'] }}" wire:navigate.hover class="about-ledger-row group/row" data-about-promise="{{ $index + 1 }}">
                                <span class="type-eyebrow tabular-nums" aria-hidden="true">{{ $number($index) }}</span>
                                <span class="about-ledger-title">{{ $promise['title'] }}</span>
                                <span class="about-ledger-text type-description">{{ $promise['text'] }}</span>
                                <span class="sr-only">: {{ $promise['label'] }}</span>
                                <x-store.icon name="arrow-right" class="about-ledger-arrow" />
                            </a>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>
    @endif

    @if ($about['reviews'] !== null)
        <div class="full-bleed border-y border-border bg-surface-muted pb-section" data-about-reviews>
            <div class="container-page">
                @include('store.home-blocks.store_reviews', ['block' => $about['reviews'], 'number' => ''])
            </div>
        </div>
    @endif

    <section id="about-visit" class="container-page section-space-top scroll-mt-24" aria-labelledby="about-visit-title" data-about-visit>
        <div @class(['about-visit', 'about-visit-plain' => $story['closing'] === null])>
            @if ($story['closing'] !== null)
                <div class="about-visit-picture">
                    <x-store.responsive-image :image="$story['closing']['image']" :alt="$story['closing']['alt']" sizes="(min-width: 64rem) 50vw, 100vw" loading="lazy" class="size-full object-cover" />
                </div>
            @endif
            <div class="about-visit-panel">
                <div class="flex min-w-0 flex-col gap-title-desc">
                    <h2 id="about-visit-title" class="type-display text-balance">{{ $word('visit_title') }}</h2>
                    <p class="type-prose max-w-prose">{{ $word('visit_text') }}</p>
                </div>
                <address class="flex min-w-0 flex-col not-italic">
                    <span class="type-caption text-text-muted">{{ $word('visit_address') }}</span>
                    <span class="type-section-title">{{ $about['visit']['address'] }}</span>
                    <x-store.link :href="$about['visit']['directions']" rel="noopener" class="tap inline-flex w-fit items-center" data-about-cta="directions">{{ $word('visit_directions') }}</x-store.link>
                </address>
                <div class="flex min-w-0 flex-col gap-title-desc">
                    <h3 class="type-caption font-normal text-text-muted">{{ $word('visit_hours') }}</h3>
                    <dl class="about-hours">
                        @foreach ($about['visit']['hours'] as $day)
                            <div class="about-hours-day">
                                <dt>{{ $day['name'] }}</dt>
                                <dd class="tabular-nums">{{ $day['hours'] === '' ? __('store.showroom.closed') : $day['hours'] }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
                <div class="flex min-w-0 flex-col gap-action sm:flex-row sm:flex-wrap">
                    @if ($about['visit']['appointment'] !== null)
                        <x-store.button :href="$about['visit']['appointment']" size="lg" data-about-cta="appointment">{{ $word('visit_appointment') }}</x-store.button>
                    @endif
                    @if ($about['visit']['whatsapp'] !== null)
                        <x-store.button :href="$about['visit']['whatsapp']" variant="secondary" size="lg" data-about-cta="whatsapp">{{ $word('visit_whatsapp') }}</x-store.button>
                    @endif
                </div>
            </div>
        </div>
    </section>
</div>
