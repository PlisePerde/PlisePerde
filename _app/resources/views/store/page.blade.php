<x-store.layout :title="$title" :robots="$robots ?? 'index, follow'" :description="$summary" :canonical="$canonical" :alternates="$alternates" page-type="page" :seo="$seo" :markdown-url="$markdownUrl" :json-ld="$jsonLd">

    <x-slot:header>
        <x-store.header :alternates="$alternates" />
    </x-slot:header>

    <x-store.page-header :schema="false" :title="$title" :description="$summary" :breadcrumbs="$breadcrumbs" />

    @if ($cover ?? null)
        <figure class="container-page section-space-bottom" data-comparison-cover>
            <x-store.responsive-image :image="$cover['image']" :alt="$cover['alt']" sizes="(min-width: 1024px) 960px, 100vw" loading="eager" class="h-auto w-full border border-border object-cover" />
        </figure>
    @endif

    @if (($galleryGroups ?? []) !== [])
        @include('store.partials.gallery-groups', ['groups' => $galleryGroups])
    @endif

    @if ($region !== null)
        <section class="container-page section-space-bottom" aria-labelledby="region-status-title" data-region-status="{{ $region['mode'] }}">
            <x-store.info-panel id="region-status" :title="__('store.service_regions.status.'.$region['mode'].'.title', ['place' => $region['place']])" :variant="$region['mode'] === 'cargo' ? 'neutral' : 'highlight'" icon="map-pin" :level="2">
                <p>{{ __('store.service_regions.status.'.$region['mode'].'.body') }}</p>
                @if ($region['mode'] !== 'mixed')
                    <p><strong>{{ __('store.service_regions.delivery', ['days' => $region['days']]) }}</strong></p>
                @endif
                <x-slot:actions>
                    @if ($region['mode'] === 'visit')
                        <x-store.button size="sm" :href="app(\App\Services\Routing\StorePages::class)->url('appointment.request')">{{ __('store.service_regions.appointment') }}</x-store.button>
                    @else
                        <x-store.button size="sm" variant="secondary" :href="app(\App\Services\Routing\StorePages::class)->url('samples')">{{ __('store.service_regions.sample') }}</x-store.button>
                    @endif
                </x-slot:actions>
            </x-store.info-panel>
        </section>
    @endif

    @if ($offering !== null)
        <section class="container-page section-space-bottom" aria-labelledby="offering-facts-title" data-offering-facts>
            <x-store.info-panel id="offering-facts" :title="$offering['facts']['title']" variant="highlight" icon="map-pin" :level="2">
                @foreach ($offering['facts']['lines'] as $line)
                    <p>{{ $line }}</p>
                @endforeach
                <x-slot:actions>
                    <x-store.button size="sm" :href="app(\App\Services\Routing\StorePages::class)->url($offering['facts']['route'])">{{ $offering['facts']['action'] }}</x-store.button>
                </x-slot:actions>
            </x-store.info-panel>
        </section>
    @endif

    @if ($comparisons !== [])
        @include('store.partials.comparison-hub')
    @elseif ($isComparison)
        @include('store.partials.comparison-item')
    @else
        @if ($introBlocks !== [])
            <section class="container-page section-space-bottom min-w-0" data-comparison-intro>
                <x-store.content-blocks :blocks="$introBlocks" />
            </section>
        @endif

        @if ($systems !== [])
            <section class="container-page section-space-bottom" aria-labelledby="systems-heading" data-system-cards>
                <div class="flex min-w-0 flex-col gap-group">
                    <x-store.title-block :title="__('store.systems.heading')" :level="2" id="systems-heading" />
                    <x-store.card-group :columns="3">
                        @foreach ($systems as $system)
                            <x-store.service-card :title="$system['title']" :summary="$system['summary']" :href="$system['path']" :link-label="__('store.systems.open')" />
                        @endforeach
                    </x-store.card-group>
                </div>
            </section>
        @endif

        @foreach ($usageCatalogue as $group)
            <section class="container-page section-space-bottom" aria-labelledby="usage-{{ $group['key'] }}-heading" data-usage-group="{{ $group['key'] }}">
                <div class="flex min-w-0 flex-col gap-group">
                    <x-store.title-block :title="$group['name']" :level="2" id="usage-{{ $group['key'] }}-heading" />
                    <p>{{ $group['introduction'] }}</p>
                    <x-store.card-group :columns="3">
                        @foreach ($group['links'] as $link)
                            <x-store.service-card :title="$link['name']" :summary="$link['summary']" :href="$link['path']" :link-label="__('store.usage_areas.open')" />
                        @endforeach
                    </x-store.card-group>
                </div>
            </section>
        @endforeach

        @if ($comparisons !== [])
            <section class="container-page section-space-bottom" aria-labelledby="comparisons-heading" data-comparison-cards>
                <div class="flex min-w-0 flex-col gap-group">
                    <x-store.title-block :title="__('store.comparisons.heading')" :level="2" id="comparisons-heading" />
                    <x-store.card-group :columns="3">
                        @foreach ($comparisons as $comparison)
                            <x-store.solution-card :title="$comparison['title']" :summary="$comparison['summary']" :href="$comparison['path']" :link-label="__('store.comparisons.open')" :image="$comparison['image']" :alt="$comparison['alt']" />
                        @endforeach
                    </x-store.card-group>
                </div>
            </section>
        @endif

        <article class="container-page section-space-bottom min-w-0">
            <div class="flex min-w-0 flex-col gap-stack">
                <x-store.content-blocks :blocks="$blocks" />
            @if ($byline)
                <p class="type-caption" data-byline>
                    @if ($byline['author'])@if ($byline['authorUrl'])<x-store.link class="underline" rel="author" :href="$byline['authorUrl']">{{ __('store.blog.by', ['author' => $byline['author']]) }}</x-store.link>@else{{ __('store.blog.by', ['author' => $byline['author']]) }}@endif · @endif
                    @if ($byline['published'])<time datetime="{{ $byline['published']->toDateString() }}">{{ app(\App\Services\Localization\ShopClock::class)->displayDate($byline['published']) }}</time>@endif
                    @if ($byline['updated'])@if ($byline['author'] || $byline['published']) · @endif{{ __('store.blog.updated') }} <time datetime="{{ $byline['updated']->toDateString() }}">{{ app(\App\Services\Localization\ShopClock::class)->displayDate($byline['updated']) }}</time>@endif
                </p>
            @endif
            </div>
        </article>
    @endif


    @if ($regionHub !== null)
        <section class="container-page section-space-bottom" aria-labelledby="region-start-heading" data-region-hub>
            <div class="flex min-w-0 flex-col gap-group">
                <x-store.title-block :title="__('store.service_regions.start_heading')" :level="2" id="region-start-heading" />
                <x-store.card-group :columns="3">
                    @foreach ($regionHub['roots'] as $root)
                        <x-store.service-card :title="$root['title']" :summary="$root['summary']" :href="$root['path']" :link-label="__('store.service_regions.open')" />
                    @endforeach
                </x-store.card-group>
                @if ($regionHub['visited'] !== [])
                    <x-store.title-block :title="__('store.service_regions.visited_heading')" :level="2" id="region-visited-heading" />
                    <ul class="flex flex-wrap gap-2" aria-labelledby="region-visited-heading">
                        @foreach ($regionHub['visited'] as $visited)
                            <li><x-store.chip :href="$visited['path']">{{ $visited['name'] }}</x-store.chip></li>
                        @endforeach
                    </ul>
                @endif
                @if ($regionHub['provinces'] !== [])
                    <x-store.title-block :title="__('store.service_regions.provinces_heading')" :level="2" id="region-provinces-heading" />
                    <ul class="flex flex-wrap gap-2" aria-labelledby="region-provinces-heading" data-region-provinces>
                        @foreach ($regionHub['provinces'] as $province)
                            <li><x-store.chip :href="$province['path']">{{ $province['name'] }}</x-store.chip></li>
                        @endforeach
                    </ul>
                @endif
                @foreach ($regionHub['districts'] as $group)
                    @php
                        $districtsHeading = __('store.service_regions.districts_heading', ['province' => $group['province']]);
                    @endphp
                    <x-store.title-block :title="$districtsHeading" :level="3" role="card" />
                    <ul class="flex flex-wrap gap-2" data-region-districts>
                        @foreach ($group['places'] as $place)
                            <li><x-store.chip :href="$place['path']">{{ $place['name'] }}</x-store.chip></li>
                        @endforeach
                    </ul>
                @endforeach
            </div>
        </section>
    @endif

    @if ($region !== null)
        @if ($region['products'] !== [])
            <section class="container-page section-space-bottom" aria-labelledby="region-products-heading" data-region-products>
                <div class="flex min-w-0 flex-col gap-group">
                    <x-store.title-block :title="__('store.service_regions.products', ['place' => $region['place']])" :level="2" id="region-products-heading" />
                    <x-store.grid>
                        @foreach ($region['products'] as $card)
                            <li><x-store.product-card :card="$card" :from-price="true" /></li>
                        @endforeach
                    </x-store.grid>
                </div>
            </section>
        @endif
        @foreach ([['children', 'region-children'], ['siblings', 'region-siblings']] as [$key, $id])
            @if ($region[$key] !== [])
                @php $heading = $key === 'children' ? __('store.service_regions.children.'.$region['level']) : __('store.service_regions.siblings'); @endphp
                <section class="container-page section-space-bottom" aria-labelledby="{{ $id }}-heading" data-region-{{ $key }}>
                    <div class="flex min-w-0 flex-col gap-group">
                        <x-store.title-block :title="$heading" :level="2" id="{{ $id }}-heading" />
                        <ul class="flex flex-wrap gap-2">
                            @foreach ($region[$key] as $place)
                                <li><x-store.chip :href="$place['path']">{{ $place['name'] }}</x-store.chip></li>
                            @endforeach
                        </ul>
                    </div>
                </section>
            @endif
        @endforeach
        @if ($region['parent'] !== null)
            <p class="container-page section-space-bottom type-caption" data-region-parent>{{ __('store.service_regions.parent') }}: <x-store.link class="underline" :href="$region['parent']['path']">{{ $region['parent']['name'] }}</x-store.link></p>
        @endif
    @endif

    @if ($catalogCards !== [])
        <section class="container-page section-space-bottom" aria-labelledby="catalog-cards-heading" data-catalog-cards>
            <div class="flex min-w-0 flex-col gap-group">
                <x-store.title-block :title="__('store.catalogs.heading')" :level="2" id="catalog-cards-heading" />
                <x-store.grid>
                    @foreach ($catalogCards as $card)
                        <li class="flex min-w-0 *:flex-1"><x-store.service-card :title="$card['name']" :summary="$card['summary']" :href="$card['path']" :link-label="__('store.catalogs.open')" /></li>
                    @endforeach
                </x-store.grid>
            </div>
        </section>
    @endif

    @if ($mountingCards !== [])
        <section class="container-page section-space-bottom" aria-labelledby="mounting-cards-heading" data-mounting-cards>
            <div class="flex min-w-0 flex-col gap-group">
                <x-store.title-block :title="__('store.mountings.heading')" :level="2" id="mounting-cards-heading" />
                <x-store.card-group :columns="3">
                    @foreach ($mountingCards as $card)
                        <x-store.service-card :title="$card['name']" :summary="$card['summary']" :href="$card['path']" :link-label="__('store.mountings.open')" />
                    @endforeach
                </x-store.card-group>
            </div>
        </section>
    @endif

    @if ($brandCards !== [])
        <section class="container-page section-space-bottom" aria-labelledby="brand-cards-heading" data-brand-cards>
            <div class="flex min-w-0 flex-col gap-group">
                <x-store.title-block :title="__('store.brands.heading')" :level="2" id="brand-cards-heading" />
                <x-store.card-group :columns="3">
                    @foreach ($brandCards as $card)
                        <x-store.service-card :title="$card['name']" :summary="$card['summary']" :href="$card['path']" :link-label="__('store.brands.open')" />
                    @endforeach
                </x-store.card-group>
            </div>
        </section>
    @endif

    @if ($corporateCards !== [])
        <section class="container-page section-space-bottom" aria-labelledby="corporate-cards-heading" data-corporate-cards>
            <div class="flex min-w-0 flex-col gap-group">
                <x-store.title-block :title="__('store.corporate.heading')" :level="2" id="corporate-cards-heading" />
                <x-store.card-group :columns="3">
                    @foreach ($corporateCards as $card)
                        <x-store.service-card :title="$card['name']" :summary="$card['summary']" :href="$card['path']" :link-label="__('store.corporate.open')" />
                    @endforeach
                </x-store.card-group>
            </div>
        </section>
    @endif

    @if ($corporate !== null && $corporate['accounts'] !== [])
        <section class="container-page section-space-bottom" aria-labelledby="bank-accounts-heading" data-bank-accounts>
            <div class="flex min-w-0 flex-col gap-group">
                <x-store.title-block :title="__('store.corporate.bank.heading')" :level="2" id="bank-accounts-heading" />
                <x-store.card-group :columns="2">
                    @foreach ($corporate['accounts'] as $account)
                        <x-store.card :title="$account['bank_name']" :level="3">
                            <dl class="type-body flex min-w-0 flex-col gap-list-item">
                                <div><dt class="type-caption">{{ __('store.corporate.bank.holder') }}</dt><dd class="break-words">{{ $account['account_holder'] }}</dd></div>
                                <div><dt class="type-caption">{{ __('store.corporate.bank.iban') }}</dt><dd class="break-all">{{ $account['iban'] }}</dd></div>
                                <div><dt class="type-caption">{{ __('store.corporate.bank.currency') }}</dt><dd>{{ $account['currency_code'] }}</dd></div>
                            </dl>
                        </x-store.card>
                    @endforeach
                </x-store.card-group>
            </div>
        </section>
    @endif

    @if ($corporate !== null && $corporate['dealer'])
        <section class="container-page section-space-bottom flex min-w-0 flex-col gap-group" aria-labelledby="dealer-form-heading" data-dealer-form>
            <div class="flex min-w-0 flex-col gap-title-desc">
                <h2 id="dealer-form-heading" class="type-section-title">{{ __('store.corporate.dealer.title') }}</h2>
                <p class="type-description max-w-(--container-prose)">{{ __('store.corporate.dealer.text') }}</p>
            </div>
            <livewire:store.dealer-application-form />
        </section>
    @endif

    @if ($offeringCards !== [])
        <section class="container-page section-space-bottom" aria-labelledby="offering-cards-heading" data-offering-cards>
            <div class="flex min-w-0 flex-col gap-group">
                <x-store.title-block :title="__('store.service_offerings.heading')" :level="2" id="offering-cards-heading" />
                <x-store.card-group :columns="3">
                    @foreach ($offeringCards as $card)
                        <x-store.service-card :title="$card['name']" :summary="$card['summary']" :href="$card['path']" :link-label="__('store.service_offerings.open')" />
                    @endforeach
                </x-store.card-group>
            </div>
        </section>
    @endif


    @if ($offering !== null)
        @if ($offering['others'] !== [])
            <section class="container-page section-space-bottom" aria-labelledby="offering-others-heading" data-offering-others>
                <div class="flex min-w-0 flex-col gap-group">
                    <x-store.title-block :title="__('store.service_offerings.others')" :level="2" id="offering-others-heading" />
                    <ul class="flex flex-wrap gap-2">
                        @foreach ($offering['others'] as $other)
                            <li><x-store.chip :href="$other['path']">{{ $other['name'] }}</x-store.chip></li>
                        @endforeach
                    </ul>
                </div>
            </section>
        @endif
        @if ($offering['hub'] !== null)
            <p class="container-page section-space-bottom type-caption" data-offering-hub>{{ __('store.service_offerings.all') }}: <x-store.link class="underline" :href="$offering['hub']['url']">{{ $offering['hub']['name'] }}</x-store.link></p>
        @endif
    @endif

    @if ($usageArea !== null)
        <section class="container-page section-space-bottom" aria-labelledby="usage-next-title" data-usage-next>
            <x-store.info-panel id="usage-next" :title="__('store.usage_areas.next.title')" variant="highlight" icon="map-pin" :level="2">
                <p>{{ __('store.usage_areas.next.body') }}</p>
                <x-slot:actions>
                    <x-store.button size="sm" variant="secondary" :href="app(\App\Services\Routing\StorePages::class)->url('samples')">{{ __('store.usage_areas.next.sample') }}</x-store.button>
                    <x-store.button size="sm" :href="app(\App\Services\Routing\StorePages::class)->url('appointment.request')">{{ __('store.usage_areas.next.appointment') }}</x-store.button>
                </x-slot:actions>
            </x-store.info-panel>
        </section>
        @if ($usageArea['others'] !== [])
            @php($usageOthersTitle = __('store.usage_areas.others', ['group' => $usageArea['group']]))
            <section class="container-page section-space-bottom" aria-labelledby="usage-others-heading" data-usage-others>
                <div class="flex min-w-0 flex-col gap-group">
                    <x-store.title-block :title="$usageOthersTitle" :level="2" id="usage-others-heading" />
                    <ul class="flex flex-wrap gap-2">
                        @foreach ($usageArea['others'] as $other)
                            <li><x-store.chip :href="$other['path']">{{ $other['name'] }}</x-store.chip></li>
                        @endforeach
                    </ul>
                </div>
            </section>
        @endif
        @if ($usageArea['hub'] !== null)
            <p class="container-page section-space-bottom type-caption" data-usage-hub>{{ __('store.usage_areas.all') }}: <x-store.link class="underline" :href="$usageArea['hub']['url']">{{ $usageArea['hub']['name'] }}</x-store.link></p>
        @endif
    @endif

    @if ($catalog !== null)
        @if ($catalog['cards'] !== [])
            <section class="container-page section-space-bottom" aria-labelledby="catalog-products-heading" data-catalog-products>
                <div class="flex min-w-0 flex-col gap-group">
                    <x-store.title-block :title="__('store.catalogs.products')" :level="2" id="catalog-products-heading" />
                    <x-store.grid>
                        @foreach ($catalog['cards'] as $card)
                            <li><x-store.product-card :card="$card" /></li>
                        @endforeach
                    </x-store.grid>
                    @if ($catalog['category'] !== null)
                        <p><x-store.link class="underline" :href="$catalog['category']['url']">{{ $catalog['category']['label'] }}</x-store.link></p>
                    @endif
                </div>
            </section>
        @endif
        @if ($catalog['others'] !== [])
            <section class="container-page section-space-bottom" aria-labelledby="catalog-others-heading" data-catalog-others>
                <div class="flex min-w-0 flex-col gap-group">
                    <x-store.title-block :title="__('store.catalogs.others')" :level="2" id="catalog-others-heading" />
                    <ul class="flex flex-wrap gap-2">
                        @foreach ($catalog['others'] as $other)
                            <li><x-store.chip :href="$other['path']">{{ $other['name'] }}</x-store.chip></li>
                        @endforeach
                    </ul>
                </div>
            </section>
        @endif
        @if ($catalog['hub'] !== null)
            <p class="container-page section-space-bottom type-caption" data-catalog-hub>{{ __('store.catalogs.all') }}: <x-store.link class="underline" :href="$catalog['hub']['url']">{{ $catalog['hub']['name'] }}</x-store.link></p>
        @endif
    @endif

    @if ($mounting !== null)
        <section class="container-page section-space-bottom" aria-labelledby="mounting-next-title" data-mounting-next>
            <x-store.info-panel id="mounting-next" :title="__('store.mountings.next.title')" variant="highlight" icon="map-pin" :level="2">
                <p>{{ __('store.mountings.next.body') }}</p>
                <x-slot:actions>
                    <x-store.button size="sm" variant="secondary" :href="app(\App\Services\Routing\StorePages::class)->url('samples')">{{ __('store.mountings.next.sample') }}</x-store.button>
                    <x-store.button size="sm" :href="app(\App\Services\Routing\StorePages::class)->url('appointment.request')">{{ __('store.mountings.next.appointment') }}</x-store.button>
                </x-slot:actions>
            </x-store.info-panel>
        </section>
        @if ($mounting['others'] !== [])
            <section class="container-page section-space-bottom" aria-labelledby="mounting-others-heading" data-mounting-others>
                <div class="flex min-w-0 flex-col gap-group">
                    <x-store.title-block :title="__('store.mountings.others')" :level="2" id="mounting-others-heading" />
                    <ul class="flex flex-wrap gap-2">
                        @foreach ($mounting['others'] as $other)
                            <li><x-store.chip :href="$other['path']">{{ $other['name'] }}</x-store.chip></li>
                        @endforeach
                    </ul>
                </div>
            </section>
        @endif
        @if ($mounting['hub'] !== null)
            <p class="container-page section-space-bottom type-caption" data-mounting-hub>{{ __('store.mountings.all') }}: <x-store.link class="underline" :href="$mounting['hub']['url']">{{ $mounting['hub']['name'] }}</x-store.link></p>
        @endif
    @endif

    @if ($info !== null)
        @if ($info['calculator'])
            <section class="container-page section-space-bottom" aria-labelledby="info-calculator-heading" data-info-calculator>
                <div class="flex min-w-0 flex-col gap-group">
                    <x-store.title-block :title="__('store.info_pages.calculator')" :level="2" id="info-calculator-heading" />
                    <livewire:store.price-calculator />
                </div>
            </section>
        @endif
        @if ($info['products'] !== [])
            <section class="container-page section-space-bottom" aria-labelledby="info-products-heading" data-info-products>
                <div class="flex min-w-0 flex-col gap-group">
                    <x-store.title-block :title="__('store.info_pages.'.$info['key'])" :level="2" id="info-products-heading" />
                    <x-store.grid>
                        @foreach ($info['products'] as $card)
                            <li><x-store.product-card :card="$card" /></li>
                        @endforeach
                    </x-store.grid>
                </div>
            </section>
        @endif
        @if ($info['varieties'] !== [])
            <section class="container-page section-space-bottom" aria-labelledby="info-varieties-heading" data-info-varieties>
                <div class="flex min-w-0 flex-col gap-group">
                    <x-store.title-block :title="__('store.info_pages.varieties')" :level="2" id="info-varieties-heading" />
                    <x-store.card-group :columns="3">
                        @foreach ($info['varieties'] as $variety)
                            <x-store.service-card :title="$variety['name']" :summary="$variety['summary']" :href="$variety['path']" :link-label="__('store.catalogs.open')" />
                        @endforeach
                    </x-store.card-group>
                </div>
            </section>
        @endif
        @if ($info['colours'] !== [])
            <section class="container-page section-space-bottom" aria-labelledby="info-colours-heading" data-info-colours>
                <div class="flex min-w-0 flex-col gap-group">
                    <x-store.title-block :title="__('store.info_pages.colours')" :level="2" id="info-colours-heading" />
                    <ul class="flex flex-wrap gap-stack">
                        @foreach ($info['colours'] as $colour)
                            <li class="flex items-center gap-title-desc-tight">
                                <svg aria-hidden="true" viewBox="0 0 28 28" class="size-7 border border-border-strong"><rect width="28" height="28" fill="{{ $colour['hex'] }}" /></svg>
                                <span class="type-body">{{ $colour['name'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </section>
        @endif
        @if ($info['reviews'])
            <section class="container-page section-space-bottom" aria-labelledby="info-reviews-heading" data-info-reviews>
                <div class="flex min-w-0 flex-col gap-group">
                    <x-store.title-block :title="__('store.info_pages.reviews')" :level="2" id="info-reviews-heading" />
                    <livewire:store.store-review-list />
                </div>
            </section>
        @endif
    @endif

    @include('store.partials.related-links', ['type' => 'page', 'id' => $relatedSourceId])

    @if ($comparisons === [] && ! $isComparison)
        <x-store.faq :items="$faq" :titled="$faqTitled" />
    @endif

    <x-slot:footer>
        <x-store.footer />
    </x-slot:footer>
</x-store.layout>
