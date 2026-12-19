@php
    // A fabric catalogue (spec 112 design.md, ADR-0856): the opening with the counts and the PDF, then every series as a rail of fabric
    // leaves whose right edge is the cross-section of the cloth. Everything shown comes from the records (CatalogBook).
    $isSingle = count($book['series']) === 1;
    $home = app(\App\Services\Routing\ContentUrl::class)->home();
    $colours = app(\App\Services\Content\InfoPages::class)->path(\App\Enums\InfoPageKey::Colours, app()->getLocale());
    $facts = [
        ['value' => (string) $book['fabricCount'], 'label' => __('catalogue.fabrics')],
        $isSingle ? ['value' => $book['smallest'], 'label' => __('catalogue.smallest')] : ['value' => (string) count($book['series']), 'label' => __('catalogue.series')],
        ['value' => $book['largest'], 'label' => __('catalogue.largest')],
    ];
@endphp

<section class="container-page section-space-bottom" aria-labelledby="catalogue-heading" data-catalogue-opening>
    <div class="catalogue-opening">
        <div class="catalogue-opening-text">
            <x-store.title-block role="display" :title="__($isSingle ? 'catalogue.open_title_single' : 'catalogue.open_title')" :description="__($isSingle ? 'catalogue.open_text_single' : 'catalogue.open_text')" :level="2" id="catalogue-heading" />
            <dl class="catalogue-facts">
                @foreach ($facts as $fact)
                    <div class="catalogue-fact">
                        <dt class="type-caption text-text-muted">{{ $fact['label'] }}</dt>
                        <dd class="type-section-title tabular-nums">{{ $fact['value'] }}</dd>
                    </div>
                @endforeach
            </dl>
            <div class="flex min-w-0 flex-col items-start gap-title-desc">
                <x-store.button size="lg" class="w-full sm:w-auto" :href="$book['pdfPath']" download fileType="" data-catalogue-pdf><x-store.icon name="arrow-down-tray" size="sm" />{{ __('catalogue.pdf_action') }}</x-store.button>
                <p class="type-caption text-text-muted">{{ __('catalogue.pdf_note', ['count' => $book['fabricCount']]) }}@if ($book['updated'] !== null) · <time datetime="{{ $book['updated']['iso'] }}">{{ __('catalogue.updated', ['date' => $book['updated']['date']]) }}</time>@endif</p>
            </div>
        </div>
        @if ($book['cover'] !== null)
            <x-store.responsive-image :image="$book['cover']" :alt="$book['cover']->alt !== '' ? $book['cover']->alt : $book['title']" sizes="(min-width: 1024px) 58vw, 100vw" loading="eager" fetchpriority="high" class="catalogue-cover" />
        @endif
    </div>
</section>

@foreach ($book['series'] as $series)
    @php($count = count($series['fabrics']))
    <section id="{{ $series['anchor'] }}" class="container-page section-space-bottom" aria-labelledby="{{ $series['anchor'] }}-heading" data-catalogue-series="{{ $series['edge'] }}">
        <div @class(['catalogue-series', 'is-single' => $isSingle])>
            <div class="catalogue-series-side">
                <x-store.title-block role="display" :title="$series['name']" :description="$series['line']" :level="2" :id="$series['anchor'].'-heading'" />
                @if (! $isSingle && $series['image'] !== null)
                    <x-store.responsive-image :image="$series['image']" alt="" sizes="(min-width: 1024px) 33vw, 100vw" loading="lazy" class="catalogue-series-picture" />
                @endif
                <div class="catalogue-measures">
                    <x-store.dimension-line :label="__('catalogue.width', ['range' => $series['width']])" />
                    <x-store.dimension-line :label="__('catalogue.height', ['range' => $series['height']])" />
                </div>
                @if ($series['samplePath'] !== null)
                    <p><x-store.link :href="$series['samplePath']" icon="arrow-right" icon-position="end" standalone class="type-label catalogue-sample-link" data-catalogue-sample>{{ __('catalogue.series_samples') }}</x-store.link></p>
                @endif
            </div>
            <ul role="list" @class(['catalogue-leaves', 'is-few' => $count < 6, 'has-'.$count => $count < 6]) aria-label="{{ __('catalogue.leaves_label', ['series' => $series['name']]) }}">
                @foreach ($series['fabrics'] as $fabric)
                    <li class="catalogue-leaf" data-catalogue-leaf>
                        <div class="catalogue-leaf-cut is-{{ $series['edge'] }}">
                            <div @class(['catalogue-leaf-cloth', 'is-dark' => $fabric['dark'], 'is-drawn' => $fabric['image'] === null, 'is-cropped' => $fabric['crop']])>
                                @if ($fabric['image'] !== null)
                                    <x-store.responsive-image :image="$fabric['image']" :alt="$fabric['label']" sizes="(min-width: 1024px) 25vw, (min-width: 768px) 40vw, 60vw" loading="lazy" class="catalogue-leaf-photo" />
                                @else
                                    <svg class="catalogue-leaf-fill" aria-hidden="true" viewBox="0 0 10 10" preserveAspectRatio="none"><rect width="10" height="10" fill="{{ $fabric['hex'] }}" /></svg>
                                @endif
                            </div>
                        </div>
                        <p class="catalogue-leaf-name">
                            <span class="type-caption text-text-muted tabular-nums">{{ $fabric['number'] }}</span>
                            <span class="type-card-title min-w-0">{{ $fabric['name'] }}</span>
                            @if ($book['drawn'] && $fabric['image'] === null)
                                <span class="type-caption text-text-muted" data-catalogue-drawn>{{ __('catalogue.drawn_mark') }}</span>
                            @endif
                        </p>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>
@endforeach

<section class="container-page section-space-bottom" aria-labelledby="catalogue-order-heading" data-catalogue-order>
    <div class="catalogue-order">
        <x-store.title-block role="display" :title="__('catalogue.order_title')" :description="__('catalogue.order_text')" :level="2" id="catalogue-order-heading" />
        <x-store.button size="lg" variant="secondary" class="w-full sm:w-auto" :href="$home" data-catalogue-order-cta>{{ __('catalogue.order_action') }}</x-store.button>
    </div>
    @if ($book['drawn'] || $colours !== null)
        <div class="mt-stack flex min-w-0 flex-col gap-title-desc-tight">
            @if ($book['drawn'])
                <p class="type-caption text-text-muted max-w-prose" data-catalogue-drawn-note>{{ __('catalogue.drawn_note') }}</p>
            @endif
            @if ($colours !== null)
                <p class="type-caption text-text-muted" data-catalogue-colours>{{ __('catalogue.colours_link') }}<x-store.link :href="$colours">{{ __('store.colours_page.title') }}</x-store.link></p>
            @endif
        </div>
    @endif
</section>
