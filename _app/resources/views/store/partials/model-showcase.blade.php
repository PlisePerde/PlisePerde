@php
    $families = $showcase['families'];
    $total = str_pad((string) $showcase['total'], 2, '0', STR_PAD_LEFT);
    $sampleUrl = app(\App\Services\Store\SamplePage::class)->url();
    $rule = 'bg-text-strong/50';
    $live = 'transition-colors duration-(--duration-base) group-hover/index:bg-action-primary group-focus-visible/index:bg-action-primary';
    $perSquareMetre = __('store.models_page.per_square_metre');
@endphp
{{-- The Plise Perde Modelleri page (spec 102 design.md): an index of the model families drawn like the home page's model row, one
     section for each family with its figures, a buyer's words and its products on a shelf, then the families side by side in one
     table. Every figure is the shop's own (ModelShowcase); each section's id is its category's address, so a link from the home page's
     price tabs lands on it. --}}
@if ($families !== [])
    <section class="container-page section-space-bottom min-w-0" aria-labelledby="models-index-title" data-models-index>
        <div class="flex min-w-0 flex-col gap-group">
            <x-store.measured-heading id="models-index-title" :title="__('store.models_page.index_title', ['count' => $showcase['total']])" :intro="__('store.models_page.index_intro')" />
            <ol role="list" class="grid min-w-0 grid-cols-2 gap-px border border-border bg-border md:grid-cols-3 xl:grid-cols-6">
                @foreach ($families as $family)
                    <li class="flex min-w-0 bg-surface">
                        <a href="#{{ $family['anchor'] }}" class="group/index flex w-full min-w-0 flex-col gap-stack p-card transition-colors duration-(--duration-base) hover:bg-surface-muted focus-visible:focus-ring-inset" data-models-index-link="{{ $family['anchor'] }}">
                            <span aria-hidden="true" class="flex h-3 items-center gap-2 border-x border-text-strong/50 transition-colors duration-(--duration-base) group-hover/index:border-action-primary group-focus-visible/index:border-action-primary">
                                <span class="h-px flex-1 {{ $rule }} {{ $live }}"></span>
                                <span class="type-eyebrow leading-none tabular-nums">{{ $family['number'] }}</span>
                                <span class="h-px flex-1 {{ $rule }} {{ $live }}"></span>
                            </span>
                            <span class="type-card-title min-w-0 text-balance break-words">{{ $family['name'] }}</span>
                            <span class="mt-auto flex min-w-0 items-end justify-between gap-2">
                                <span class="flex min-w-0 flex-col">
                                    <span class="type-price tabular-nums">{{ $family['price'] }}</span>
                                    <span class="type-caption text-text-muted">{{ $perSquareMetre }}</span>
                                </span>
                                <x-store.icon name="arrow-down" size="sm" class="text-action-primary motion-safe:transition-transform motion-safe:duration-(--duration-base) motion-safe:group-hover/index:translate-y-0.5" />
                            </span>
                        </a>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    @foreach ($families as $family)
        @php
            $titleId = 'model-'.$family['anchor'].'-title';
            $facts = array_values(array_filter([
                ['label' => __('store.models_page.fact_price'), 'value' => $family['price'], 'price' => true],
                ['label' => __('store.models_page.fact_products'), 'value' => (string) $family['productCount'], 'price' => false],
                $family['colours'] === 0 ? null : ['label' => __('store.models_page.fact_colours'), 'value' => (string) $family['colours'], 'price' => false],
                $family['largest'] === null ? null : ['label' => __('store.models_page.fact_largest'), 'value' => $family['largest'], 'price' => false],
                $family['rating'] === null ? null : ['label' => __('store.models_page.fact_rating'), 'value' => $family['rating'], 'price' => false, 'note' => trans_choice('store.models_page.reviews', $family['reviews'], ['count' => $family['reviews']])],
            ]));
        @endphp
        <section id="{{ $family['anchor'] }}" class="container-page section-space-bottom min-w-0 scroll-mt-24" aria-labelledby="{{ $titleId }}" x-data="storeRail" x-on:resize.window.debounce.150ms="measure" data-model-family="{{ $family['anchor'] }}">
            {{-- The family's place in the range, drawn as the dimension line of the index above it; it also parts one family from the next. --}}
            <p aria-hidden="true" class="mb-group flex h-3 min-w-0 items-center gap-3 border-x border-text-strong/50">
                <span class="h-px flex-1 {{ $rule }}"></span>
                <span class="type-eyebrow leading-none tabular-nums">{{ __('store.models_page.position', ['number' => $family['number'], 'total' => $total]) }}</span>
                <span class="h-px flex-1 {{ $rule }}"></span>
            </p>
            <div class="grid min-w-0 gap-group lg:grid-cols-12 lg:gap-x-section">
                <figure @class(['relative m-0 min-w-0 overflow-hidden bg-surface-sunken aspect-[16/10] lg:col-span-5 lg:aspect-auto lg:min-h-full', 'lg:order-last' => $loop->even])>
                    @if ($family['picture'] !== null)
                        <x-store.responsive-image :image="$family['picture']" :alt="$family['name']" sizes="(min-width: 1024px) 40vw, 100vw" loading="lazy" class="absolute inset-0 size-full object-cover" />
                    @endif
                </figure>

                <div class="flex min-w-0 flex-col gap-group lg:col-span-7">
                    <div class="flex min-w-0 flex-col gap-title-desc">
                        <h2 id="{{ $titleId }}" class="type-display min-w-0 text-balance break-words">{{ $family['name'] }}</h2>
                        @if (filled($family['description']))
                            <p class="type-description min-w-0 text-text-muted">{{ $family['description'] }}</p>
                        @endif
                    </div>

                    <dl @class(['grid min-w-0 grid-cols-2 gap-px border border-border bg-border', 'sm:grid-cols-3' => count($facts) === 3, 'sm:grid-cols-4' => count($facts) === 4, 'sm:grid-cols-5' => count($facts) >= 5])>
                        @foreach ($facts as $fact)
                            <div @class(['flex min-w-0 flex-col gap-1 bg-surface p-card', 'col-span-2 sm:col-span-1' => $loop->last && count($facts) % 2 === 1])>
                                <dt class="type-label text-text-muted">{{ $fact['label'] }}</dt>
                                <dd class="m-0 flex min-w-0 flex-col">
                                    <span @class(['tabular-nums text-text-strong', 'type-price' => $fact['price'], 'type-card-title' => ! $fact['price']])>{{ $fact['value'] }}</span>
                                    @if (isset($fact['note']))
                                        <span class="type-caption text-text-muted">{{ $fact['note'] }}</span>
                                    @endif
                                </dd>
                            </div>
                        @endforeach
                    </dl>

                    @if ($family['quote'] !== null)
                        <figure class="m-0 flex min-w-0 flex-col gap-stack border-s-2 border-action-primary ps-card" data-model-quote>
                            <blockquote class="m-0 min-w-0">
                                <p class="type-body line-clamp-4 text-text-body">“{{ $family['quote']['body'] }}”</p>
                            </blockquote>
                            <figcaption class="type-caption flex min-w-0 flex-wrap items-center gap-x-2 gap-y-1">
                                <span class="font-semibold text-text-strong">{{ $family['quote']['author'] }}</span>
                                <x-store.verified-mark />
                                <span class="text-text-muted">· {{ $family['quote']['product'] }}</span>
                            </figcaption>
                        </figure>
                    @endif

                    <div class="mt-auto flex min-w-0 flex-col gap-stack sm:flex-row">
                        <x-store.button :href="$family['url']" size="lg" class="justify-between sm:min-w-64" data-models-cta="category" data-category="{{ $family['anchor'] }}">
                            <span>{{ __('store.models_page.explore') }}<span class="sr-only">: {{ $family['name'] }}</span></span>
                            <x-store.icon name="arrow-right" size="sm" />
                        </x-store.button>
                        @if ($sampleUrl !== null)
                            <x-store.button :href="$sampleUrl" variant="secondary" size="lg" data-models-cta="sample" data-category="{{ $family['anchor'] }}">{{ __('store.models_page.sample') }}</x-store.button>
                        @endif
                    </div>
                </div>
            </div>

            @if ($family['products'] !== [])
                <div class="mt-group flex min-w-0 flex-col gap-stack">
                    <ul role="list" aria-label="{{ __('store.models_page.shelf', ['name' => $family['name']]) }}" class="relative grid min-w-0 auto-cols-[62%] grid-flow-col gap-(--spacing-grid-gap) overflow-x-auto overscroll-x-contain snap-x snap-mandatory [scrollbar-width:none] sm:auto-cols-[40%] md:auto-cols-[31%] lg:auto-cols-[23%] xl:auto-cols-[18.5%] [&::-webkit-scrollbar]:hidden" x-ref="track" x-on:scroll.passive="scrolled">
                        @foreach ($family['products'] as $card)
                            <li class="relative flex min-w-0 snap-start" data-rail-tile>
                                <x-store.product-card :card="$card" :from-price="true" />
                            </li>
                        @endforeach
                    </ul>
                    {{-- Arrows and position marks only while the shelf is wider than its box; without the script it still scrolls by hand. --}}
                    <div class="flex min-w-0 items-center gap-3" x-show="scrollable" x-cloak data-rail-controls>
                        <x-store.icon-button variant="outline" :label="__('media.previous_slide')" class="max-md:hidden" x-on:click="previous" x-bind:disabled="atStart"><x-store.icon name="chevron-left" class="rtl:rotate-180" /></x-store.icon-button>
                        <x-store.icon-button variant="outline" :label="__('media.next_slide')" class="max-md:hidden" x-on:click="next" x-bind:disabled="atEnd"><x-store.icon name="chevron-right" class="rtl:rotate-180" /></x-store.icon-button>
                        <span aria-hidden="true" class="flex min-w-0 flex-1 items-center gap-1 md:w-40 md:flex-none">
                            @foreach ($family['products'] as $column => $card)
                                <span class="h-0.5 min-w-2 flex-1 bg-border-strong transition-colors duration-(--duration-base) data-[current=true]:bg-text-strong" x-show="{{ $column }} < stops" x-bind:data-current="stopFor({{ $column }})"></span>
                            @endforeach
                        </span>
                    </div>
                </div>
            @endif
        </section>
    @endforeach

    @php
        $columns = [
            'model' => __('store.models_page.col_model'),
            'price' => __('store.models_page.col_price'),
            'products' => __('store.models_page.col_products'),
            'colours' => __('store.models_page.col_colours'),
            'largest' => __('store.models_page.col_largest'),
            'rating' => __('store.models_page.col_rating'),
        ];
        $rows = array_map(static fn (array $family): array => [
            'model' => new \Illuminate\Support\HtmlString('<a href="#'.e($family['anchor']).'">'.e($family['name']).'</a>'),
            'price' => $family['price'] ?? '',
            'products' => (string) $family['productCount'],
            'colours' => $family['colours'] === 0 ? '' : (string) $family['colours'],
            'largest' => $family['largest'] ?? '',
            'rating' => $family['rating'] === null ? '' : $family['rating'].' ('.$family['reviews'].')',
            '_attributes' => ['data-models-compare-row' => $family['anchor']],
        ], $families);
    @endphp
    {{-- The band paints its own block padding, so the gap to the guide below sits on a wrapper (section-space-bottom is a padding). --}}
    <div class="section-space-bottom min-w-0">
        <section class="full-bleed min-w-0 border-y border-border bg-surface-muted py-section" aria-labelledby="models-compare-title" data-models-compare>
            <div class="container-page flex min-w-0 flex-col gap-group">
                <x-store.measured-heading id="models-compare-title" :title="__('store.models_page.compare_title')" :intro="__('store.models_page.compare_intro')" />
                <x-store.data-table :caption="__('store.models_page.compare_caption')" :hide-caption="true" :columns="$columns" :rows="$rows" :numeric="['price', 'products', 'colours', 'largest', 'rating']" :sticky="true" />
                <p class="type-caption text-text-muted">
                    @if ($showcase['taxLabel'] !== null)<strong class="text-text-strong">{{ $showcase['taxLabel'] }}</strong> · @endif{{ __('store.price_map.note') }}
                    @if ($showcase['updated'] !== null) · {{ __('store.price_map.list_updated', ['date' => '']) }}<time datetime="{{ $showcase['updated']['iso'] }}">{{ $showcase['updated']['date'] }}</time>@endif
                </p>
            </div>
        </section>
    </div>
@endif
