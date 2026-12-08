<x-store.layout :title="$name" :description="$description" :canonical="$canonical" :alternates="$alternates" :robots="$robots" page-type="product" :seo="$seo" :markdown-url="$markdownUrl" :json-ld="$jsonLd">
    <x-store.analytics-event :event="$analyticsEvent" />

    <x-slot:header>
        <x-store.header :alternates="$alternates" />
    </x-slot:header>

    <x-store.page-header type="product" :schema="false" :title="$name" :description="$shortDescription" :breadcrumbs="$breadcrumbs" data-recent-product="{{ $productPublicId }}" />

    <section class="container-page section-space-bottom flex min-w-0 flex-wrap items-start gap-x-14 gap-y-group pt-stack">
        <div class="product-media flex min-w-0 flex-1 basis-[32rem] flex-col gap-title-desc">
            <x-store.product-media :gallery="$gallery" :name="$name" />
        </div>

        <div class="flex min-w-0 flex-1 basis-[26rem] flex-col gap-group">
            <div class="flex min-w-0 flex-col gap-title-desc">
                @if ($badges !== [])
                    <ul role="list" class="flex flex-wrap gap-2">
                        @foreach ($badges as $variant => $label)
                            <li><x-store.badge :variant="$variant">{{ $label }}</x-store.badge></li>
                        @endforeach
                    </ul>
                @endif
                @if ($sku)
                    <p class="type-data break-words">{{ __('product_page.sku') }}: <bdi dir="ltr" data-product-sku x-data="{ sku: @js($sku) }" x-on:product-sku-changed.window="sku = $event.detail.sku" x-text="sku">{{ $sku }}</bdi></p>
                @endif
                @if ($brandLink !== null)
                    <p class="type-data break-words" data-product-brand>{{ __('store.brands.by') }} <x-store.link class="underline" :href="$brandLink['path']">{{ $brandLink['name'] }}</x-store.link></p>
                @endif
                @if ($colours !== [])
                    <ul role="list" aria-label="{{ __('colours.product.colour') }}" class="flex min-w-0 flex-wrap items-center gap-3" data-product-colours>
                        @foreach ($colours as $colour)
                            <li class="type-body flex items-center gap-2">
                                <svg aria-hidden="true" viewBox="0 0 20 20" class="size-5 shrink-0 border border-border-strong"><rect width="20" height="20" fill="{{ $colour['hex'] }}" /></svg>
                                <span>{{ $colour['name'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
                <div class="flex min-w-0 flex-wrap gap-2">
                    <x-store.button variant="secondary" size="sm" class="w-fit" data-favorite-toggle data-product="{{ $productPublicId }}" aria-pressed="false"><span data-favorite-label="off">{{ __('store.favorites.add') }}</span><span data-favorite-label="on" hidden>{{ __('store.favorites.remove') }}</span></x-store.button>
                    @if ($shareShown)
                        <x-store.button variant="secondary" size="sm" class="w-fit" data-shell-share><x-store.icon name="share" size="sm" />{{ __('store.pwa.share') }}</x-store.button>
                    @endif
                    <x-store.compare-toggle :id="$productPublicId" :name="$name" :url="$canonical" />
                </div>
                @if ($memberPrice ?? null)
                    <div class="flex flex-col gap-2" data-product-price>
                        <x-store.price :amount="$memberPrice" :starting-from="true" size="lg" />
                        <p class="type-eyebrow" data-dealer-price>{{ __('store.cart.dealer_price') }}</p>
                        @if ($priceBlock && $priceBlock['vatLabel'])
                            <p class="type-caption">{{ $priceBlock['vatLabel'] }}</p>
                        @endif
                    </div>
                @elseif ($priceBlock)
                    <div class="flex flex-col gap-2" data-product-price>
                        <x-store.price :amount="$priceBlock['price']" :compare-at="$priceBlock['compareAt']" :starting-from="true" size="lg" />
                        @if ($defaultSize)
                            <p class="type-body" data-default-size>{{ __('seo.default_size', ['size' => $defaultSize]) }}</p>
                        @endif
                        @if ($priceBlock['vatLabel'])
                            <p class="type-caption">{{ $priceBlock['vatLabel'] }}@if ($priceBlock['vatGross'] !== null) · {{ $priceBlock['vatGross'] }}@endif</p>
                        @endif
                        @if ($unitPrice !== null && $priceBlock['compareAt'] === null)
                            <x-store.unit-price :amount="$unitPrice" unit="m2" :show-basis="true" />
                        @endif
                        @if ($priceBlock['saleEnds'])
                            <p class="type-body" data-sale-ends>{{ $priceBlock['saleEnds'] }}</p>
                        @endif
                        @if ($priceBlock['saleLowestPrice'] !== null || $priceBlock['saleEndsAt'] !== null)
                            <x-store.promo-terms :valid-from="$priceBlock['saleStartsAt']" :valid-until="$priceBlock['saleEndsAt']" :lowest-price="$priceBlock['saleLowestPrice']" />
                        @endif
                        @if ($priceBlock['cartBadge'])
                            <p><x-store.badge variant="cart-discount">{{ $priceBlock['cartBadge'] }}</x-store.badge></p>
                            <p class="type-caption" data-cart-condition>{{ $priceBlock['cartCondition'] }}</p>
                        @endif
                        @if ($priceBlock['installment'])
                            <p class="type-body" data-installment-note>{{ $priceBlock['installment'] }}</p>
                        @endif
                    </div>
                @endif
                @if ($isMadeToMeasure && $leadDays)
                    <x-store.production-line :days="$leadDays" :estimated-date="$estimatedDelivery" />
                @endif
                @if ($isMadeToMeasure)
                    <p class="type-body" data-withdrawal-exempt>{{ __('store.wizard.withdrawal_exempt') }}</p>
                @elseif ($withdrawalDays !== null)
                    <p class="type-body" data-withdrawal-period>{{ trans_choice('store.wizard.withdrawal_period', $withdrawalDays, ['days' => $withdrawalDays]) }}</p>
                @endif
                <x-store.store-rating class="text-text-body" />
            </div>

            <div class="min-w-0 border-t border-border pt-stack">
                @if ($isPurchasable)
                    <livewire:store.product-wizard :product-id="$productId" />
                @else
                    <livewire:store.simple-add-to-cart :product-id="$productId" />
                @endif
            </div>

            <x-store.trust-badges :items="$trustItems" layout="grid" />
        </div>
    </section>

    {{-- The bar below the fold shows the price this visitor pays: a dealer's own price where there is one. --}}
    @php
        $barPrice = ($memberPrice ?? null) ?? ($priceBlock['price'] ?? null);
    @endphp
    @if ($isPurchasable && $barPrice !== null)
        <x-store.sticky-cta :label="__('store.cart.add')">
            <x-slot:price>
                <x-store.price :amount="$barPrice" :starting-from="true" />
                @if ($memberPrice ?? null)
                    <span class="type-eyebrow" data-bar-dealer-price>{{ __('store.cart.dealer_price') }}</span>
                @endif
            </x-slot:price>
        </x-store.sticky-cta>
    @endif

    @php
        $tabs = array_filter([
            'description' => $description || $descriptionBlocks !== [] ? __('product_page.tabs.description') : null,
            'specs' => $specifications !== [] ? __('product_page.tabs.specs') : null,
            'delivery' => __('storefront_states.delivery_tab'),
            'reviews' => $ratingSummary ? __('product_page.tabs.reviews').' ('.$ratingSummary['count'].')' : null,
            'questions' => __('product_page.tabs.questions'),
        ]);
    @endphp
    <section class="container-page section-space-bottom min-w-0" aria-label="{{ __('product_page.tabs.label') }}">
        <x-store.tabs :tabs="$tabs" :folded="$sectionsFolded">
            @if ($description || $descriptionBlocks !== [])
                <x-store.tab-panel id="description" :title="__('product_page.tabs.description')">
                    @if ($descriptionHtml)
                        <x-store.prose class="max-w-(--container-prose)">{{ \App\Services\Content\RichText::render($descriptionHtml) }}</x-store.prose>
                    @endif
                    @if ($descriptionBlocks !== [])
                        <div class="mt-stack max-w-(--container-prose) min-w-0" data-description-blocks><x-store.content-blocks :blocks="$descriptionBlocks" /></div>
                    @endif
                </x-store.tab-panel>
            @endif
            @if ($specifications !== [])
                <x-store.tab-panel id="specs" :title="__('store.specs.title')">
                    <x-store.spec-table :rows="$specifications" :tabular="[__('store.specs.width'), __('store.specs.height')]" />
                    <x-store.fabric-table :columns="$fabricTable['columns']" :rows="$fabricTable['rows']" class="pt-stack" />
                </x-store.tab-panel>
            @endif
            <x-store.tab-panel id="delivery" :title="__('storefront_states.delivery_tab')">
                <div class="type-body flex max-w-(--container-prose) min-w-0 flex-col gap-paragraph" data-delivery-tab>
                    @if ($shippingNote !== null)
                        <p data-shipping-note>{{ $shippingNote }}</p>
                    @endif
                    @if ($isMadeToMeasure)
                        <p>{{ __('store.wizard.withdrawal_exempt') }}</p>
                    @endif
                    @if ($deliveryLinks !== [])
                        <ul role="list" class="flex flex-col">
                            @foreach ($deliveryLinks as $link)
                                <li><x-store.link :href="$link['url']" class="tap inline-flex items-center underline">{{ $link['label'] }}</x-store.link></li>
                            @endforeach
                        </ul>
                    @else
                        <p>{{ __('storefront_states.delivery_ask') }}</p>
                        <p><x-store.link :href="app(\App\Services\Routing\StorePages::class)->url('contact')" class="tap inline-flex items-center underline">{{ __('storefront_states.contact') }}</x-store.link></p>
                    @endif
                </div>
            </x-store.tab-panel>
            @if ($ratingSummary)
                <x-store.tab-panel id="reviews" :title="__('store.reviews.title')">
                    <livewire:store.product-reviews :product-id="$productId" :photos-only="$photoFilter['on']" :all-url="$photoFilter['offUrl']" :photos-url="$photoFilter['onUrl']" />
                </x-store.tab-panel>
            @endif
            <x-store.tab-panel id="questions" :title="__('product_page.tabs.questions')">
                <livewire:store.product-questions :product-id="$productId" />
            </x-store.tab-panel>
        </x-store.tabs>
    </section>

    @include('store.partials.related-links', ['type' => 'product', 'id' => $relatedSourceId])

    <x-store.faq :items="$faq" />

    <div class="container-page [&:has(>div>*)]:pb-section">
        <livewire:store.offer-strip :product-id="$productId" lazy />
    </div>

    @if ($complementary !== [])
        <section class="container-page section-space-bottom flex min-w-0 flex-col gap-group" aria-labelledby="complementary-heading">
            <h2 id="complementary-heading" class="type-section-title">{{ __('store.specs.complementary') }}</h2>
            <x-store.grid>
                @foreach ($complementary as $card)
                    <li><x-store.product-card :card="$card" :from-price="true" :compare="true" /></li>
                @endforeach
            </x-store.grid>
        </section>
    @endif

    @if ($similar !== [])
        <section class="container-page section-space-bottom flex min-w-0 flex-col gap-group" aria-labelledby="similar-heading">
            <h2 id="similar-heading" class="type-section-title">{{ __('store.specs.similar') }}</h2>
            <x-store.grid>
                @foreach ($similar as $card)
                    <li><x-store.product-card :card="$card" :from-price="true" :compare="true" /></li>
                @endforeach
            </x-store.grid>
        </section>
    @endif

    @if ($guides !== [])
        <nav class="container-page section-space-bottom flex min-w-0 flex-col gap-title-desc" aria-labelledby="guides-heading">
            <h2 id="guides-heading" class="type-section-title">{{ __('seo.guides') }}</h2>
            <ul role="list" class="flex flex-wrap gap-x-6 gap-y-2">
                @foreach ($guides as $guide)
                    <li><x-store.link :href="$guide['url']" class="tap inline-flex min-h-11 items-center break-words underline">{{ $guide['name'] }}</x-store.link></li>
                @endforeach
            </ul>
        </nav>
    @endif

    <x-store.recently-viewed />

    @if ($guaranteeNotice = app(\App\Services\Store\GuaranteeNotice::class)->for(app()->getLocale()))
        <div class="container-page pb-stack"><x-store.guarantee-notice :notice="$guaranteeNotice" /></div>
    @endif

    @if ($isMadeToMeasure && ($guarantee = app(\App\Services\Returns\MeasureGuarantee::class)->offer(app()->getLocale())) !== null)
        <div class="container-page pb-stack"><x-store.measure-guarantee :offer="$guarantee" /></div>
    @endif

    @if ($certificates !== [])
        <div class="container-page pb-stack"><x-store.certificates :certificates="$certificates" /></div>
    @endif

    <x-store.product-warranty :rows="$warranty" />
    <x-store.product-limits :text="$limitations" />
    <x-store.product-safety :warning="$safetyWarning" :notices="$safetyNotices" />

    <x-slot:footer>
        <x-store.footer />
    </x-slot:footer>
</x-store.layout>
