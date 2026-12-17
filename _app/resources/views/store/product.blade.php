<x-store.layout :title="$name" :description="$description" :canonical="$canonical" :alternates="$alternates" :robots="$robots" page-type="product" :seo="$seo" :markdown-url="$markdownUrl" :json-ld="$jsonLd" :keywords="collect($facts)->firstWhere('key', 'tags')['value'] ?? null">
    <x-store.analytics-event :event="$analyticsEvent" />

    <x-slot:header>
        <x-store.header :alternates="$alternates" />
    </x-slot:header>

    <x-store.page-header :schema="false" :title="$name" :description="$tagline" :breadcrumbs="$breadcrumbs" data-recent-product="{{ $productPublicId }}" data-recent-limit="{{ max(1, app(\App\Settings\AppearanceSettings::class)->recently_viewed_count) }}" />

    @php
        // The "new" badge sits on the picture; the other badges stay with the text.
        $onPicture = array_flip(['new']);
        $mediaBadges = array_intersect_key($badges, $onPicture);
        // The made-to-measure badge sits in the top corner of the picture and explains itself in a hint; the other text badges stay beside the title.
        $measureBadge = $badges['made-to-measure'] ?? null;
        $textBadges = array_diff_key($badges, $onPicture, ['made-to-measure' => true]);
        // Stock state and brand sit with the production time in the summary; the rest of the facts stay under the picture.
        $availabilityFact = collect($facts)->firstWhere('key', 'availability');
        $parcelKeys = ['weight', 'package'];
        $otherFacts = array_values(array_filter($facts, static fn (array $fact): bool => ! in_array($fact['key'], ['availability', 'warranty', 'material', ...$parcelKeys], true)));
        // The weight and the box are about the shipment, so they sit in the delivery tab.
        $parcelFacts = array_values(array_filter($facts, static fn (array $fact): bool => in_array($fact['key'], $parcelKeys, true)));
        $hasProductionLine = $isMadeToMeasure && $leadDays;
    @endphp
    <section class="container-page section-space flex min-w-0 flex-wrap items-start gap-x-14 gap-y-group">
        <div class="product-media flex min-w-0 flex-1 basis-[32rem] flex-col gap-stack">
            <x-store.product-media :gallery="$gallery" :video="$video" :name="$name" :badges="$mediaBadges" :top-end="$measureBadge" :top-end-hint="__('product_page.badge.made_to_measure_hint')" />
            @php
                // The short facts sit in a divided row like the production row on the right; the tags are a line of their own below it.
                $rowFacts = array_values(array_filter($otherFacts, static fn (array $fact): bool => $fact['key'] !== 'tags'));
                $tagsFact = collect($otherFacts)->firstWhere('key', 'tags');
            @endphp
            <x-store.product-facts :row-facts="$rowFacts" :tags-fact="$tagsFact" class="max-sm:hidden" />
        </div>

        <div class="flex min-w-0 flex-1 basis-[26rem] flex-col gap-group" data-tooltip-bounds>
            <div class="flex min-w-0 flex-col gap-title-desc">
                <div class="flex min-w-0 flex-wrap items-center gap-x-3 gap-y-title-desc">
                    @if ($textBadges !== [])
                        <ul role="list" class="flex flex-wrap gap-2">
                            @foreach ($textBadges as $variant => $label)
                                <li><x-store.badge :variant="$variant">{{ $label }}</x-store.badge></li>
                            @endforeach
                        </ul>
                    @endif
                    @if ($colours !== [])
                        <ul role="list" aria-label="{{ __('colours.product.colour') }}" class="flex min-w-0 flex-wrap items-center gap-3" data-product-colours>
                            @foreach ($colours as $colour)
                                <li class="flex items-center">
                                    {{-- The name stays in the text for search engines and screen readers; the eye sees the swatch and, on hover or focus, "Fabric colour: name". --}}
                                    <x-store.tooltip :id="'product-colour-tip-'.$loop->index" :text="__('colours.product.colour').': '.$colour['name']">
                                        <span tabindex="0" class="inline-flex items-center">
                                            <svg aria-hidden="true" viewBox="0 0 20 20" class="size-5 shrink-0 border border-border-strong"><rect width="20" height="20" fill="{{ $colour['hex'] }}" /></svg>
                                            <span class="sr-only">{{ $colour['name'] }}</span>
                                        </span>
                                        <x-slot:visual>
                                            {{-- The fabric colour as a square swatch, outlined so a dark colour shows on the dark hint. --}}
                                            <svg aria-hidden="true" viewBox="0 0 16 16" class="size-4 shrink-0 border border-text-inverse/60" data-colour-swatch><rect width="16" height="16" fill="{{ $colour['hex'] }}" /></svg>
                                        </x-slot:visual>
                                    </x-store.tooltip>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                    <p class="type-section-title min-w-0 break-words" data-product-name>{{ $name }}</p>
                    @if ($ratingSummary)
                        <p class="type-data min-w-0 md:ms-auto" data-product-rating>
                            <a href="#panel-reviews" data-open-tab="reviews" class="tap flex min-w-0 flex-wrap items-center gap-x-2 gap-y-1 md:justify-end"><span class="sr-only">{{ __('product_page.facts.rating_label') }}:</span>
                                <span class="border border-border-strong px-2 py-0.5 font-medium text-text-strong" data-rating-value>{{ \App\Services\Reviews\RatingAverage::display($ratingSummary['average'], app()->getLocale()) }}</span>
                                <x-store.stars :value="$ratingSummary['average']" />
                                <span class="min-w-0 break-words">{{ __('product_page.facts.rating_count', ['count' => $ratingSummary['count']]) }}</span>
                                @if (app(\App\Services\Reviews\ReviewService::class)->withPhotosCount($productId) > 0)
                                    <x-store.icon name="camera" size="sm" class="text-text-strong" data-rating-photos="" /><span class="sr-only">{{ __('product_page.facts.rating_photos') }}</span>
                                @endif
                            </a>
                        </p>
                    @endif
                </div>
                @if ($shortDescription)
                    <div x-data="clampText" x-on:resize.window.debounce.150ms="measure()" class="mb-description-after min-w-0">
                        <p id="product-short-description" x-ref="text" x-bind:class="{ 'line-clamp-2': overflowing && ! expanded }" class="type-description">{{ $shortDescription }}</p>
                        <x-store.button variant="link" x-cloak x-show="overflowing" aria-controls="product-short-description" x-bind:aria-expanded="expanded" x-on:click="toggle()" x-text="expanded ? {{ \Illuminate\Support\Js::from(__('store.read_less')) }} : {{ \Illuminate\Support\Js::from(__('store.read_more')) }}">{{ __('store.read_more') }}</x-store.button>
                    </div>
                @endif
                <div class="flex min-w-0 items-start gap-2" data-product-price-row>
                    <div class="min-w-0 flex-1">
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
                            @if ($unitPrice !== null && $priceBlock['compareAt'] === null)
                                <div class="flex min-w-0 flex-wrap items-center justify-between gap-x-2 gap-y-0 border border-border px-3 min-h-11 md:gap-x-group md:px-card" data-price-card>
                                    <span class="type-label min-w-0 break-words">{{ __('shopping.unit_price.card_label') }}</span>
                                    <x-store.price :amount="$priceBlock['price']" :starting-from="true" :quiet-label="true" size="lg" />
                                </div>
                            @else
                                <x-store.price :amount="$priceBlock['price']" :compare-at="$priceBlock['compareAt']" :starting-from="true" :quiet-label="true" size="lg" />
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
                    </div>
                    <div class="flex shrink-0 flex-nowrap justify-end gap-1" data-product-tools>
                        <x-store.tooltip id="tip-product-favorite" :text="__('store.favorites.add')" placement="start">
                            <x-store.icon-button icon="heart" :label="__('store.favorites.add')" variant="outline" data-favorite-toggle data-product="{{ $productPublicId }}" data-tooltip-on="{{ __('store.favorites.remove') }}" data-tooltip-off="{{ __('store.favorites.add') }}" aria-pressed="false" aria-describedby="tip-product-favorite" class="aria-pressed:text-action-primary [&[aria-pressed=true]_svg]:fill-current" />
                        </x-store.tooltip>
                        @if ($shareShown)
                            <x-store.tooltip id="tip-product-share" :text="__('store.pwa.share')" placement="start">
                                <x-store.icon-button icon="share" :label="__('store.pwa.share')" variant="outline" data-shell-share aria-describedby="tip-product-share" />
                            </x-store.tooltip>
                        @endif
                        <x-store.tooltip id="tip-product-compare" :text="__('commerce.compare.toggle')" placement="start">
                            <x-store.compare-toggle :id="$productPublicId" :name="$name" :url="$canonical" :icon-only="true" :large="true" />
                        </x-store.tooltip>
                    </div>
                </div>
                @if ($hasProductionLine || $brandLink !== null || $sku || $availabilityFact !== null)
                    {{-- Four cells split by vertical rules, the same on every screen width: production, brand, stock code, stock state. --}}
                    <div class="grid min-w-0 grid-flow-col auto-cols-fr divide-x divide-border border border-border *:min-w-0 *:px-2 *:py-title-desc" data-product-summary-row>
                        @if ($hasProductionLine)
                            <x-store.production-line :days="$leadDays" :text="$leadText" :estimated-date="$estimatedDelivery" />
                        @endif
                        @if ($brandLink !== null)
                            <p class="type-data break-words" data-product-brand>{{ __('store.brands.by') }} <x-store.link class="font-semibold underline" :href="$brandLink['path']">{{ $brandLink['name'] }}</x-store.link></p>
                        @endif
                        @if ($sku)
                            <p class="type-data break-words">{{ __('product_page.sku') }}: <bdi dir="ltr" class="inline-block font-semibold" data-product-sku x-data="{ sku: @js($sku) }" x-on:product-sku-changed.window="sku = $event.detail.sku" x-text="sku">{{ $sku }}</bdi></p>
                        @endif
                        @if ($availabilityFact !== null)
                            <p class="type-data break-words" data-product-fact="availability">{{ $availabilityFact['label'] }}: <bdi class="inline-block font-semibold">{{ $availabilityFact['value'] }}</bdi></p>
                        @endif
                    </div>
                @endif
                @if (! $isMadeToMeasure && $withdrawalDays !== null)
                    <p class="type-body" data-withdrawal-period>{{ trans_choice('store.wizard.withdrawal_period', $withdrawalDays, ['days' => $withdrawalDays]) }}</p>
                @endif
                <x-store.store-rating class="text-text-body" />
            </div>

            <div class="min-w-0">
                @if ($isPurchasable)
                    <livewire:store.product-wizard :product-id="$productId" />
                @elseif ($isSampleSet)
                    <livewire:store.sample-set-picker :product-id="$productId" />
                @else
                    <livewire:store.simple-add-to-cart :product-id="$productId" />
                @endif
            </div>

            @if ($dispatch !== null)
                <x-store.dispatch-notice :notice="$dispatch" />
            @endif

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
        $hasLimits = \App\Services\Content\RichText::plain($limitations) !== '';
        $hasSafety = app(\App\Services\Store\ProductSafetyContent::class)->for(is_string($safetyWarning) ? $safetyWarning : null, $safetyNotices) !== null;
        $questionCount = count(app(\App\Services\Questions\ProductQuestionService::class)->published($productId));
        $tabs = array_filter([
            'description' => $description || $descriptionBlocks !== [] ? __('product_page.tabs.description') : null,
            'specs' => $specifications !== [] ? __('product_page.tabs.specs') : null,
            'delivery' => __('storefront_states.delivery_tab'),
            'warranty' => $warranty !== [] ? __('product_page.warranty.title') : null,
            'certificates' => $certificates !== [] ? __('eu_obligations.certificates') : null,
            'limits' => $hasLimits ? __('wizard_details.limitations_title') : null,
            'safety' => $hasSafety ? __('eu_obligations.safety_title') : null,
            'faq' => $faq !== [] ? __('seo.faq') : null,
            'reviews' => $ratingSummary ? __('product_page.tabs.reviews').' ('.$ratingSummary['count'].')' : null,
            'questions' => __('product_page.tabs.questions').($questionCount > 0 ? ' ('.$questionCount.')' : ''),
        ]);
    @endphp
    @if ($rowFacts !== [] || $tagsFact)
        {{-- On a phone the facts leave the picture's column, which the wizard follows, and sit right above the tabs. --}}
        <div class="container-page section-space-bottom min-w-0 sm:hidden">
            <x-store.product-facts :row-facts="$rowFacts" :tags-fact="$tagsFact" />
        </div>
    @endif
    <section class="container-page section-space-bottom min-w-0" aria-label="{{ __('product_page.tabs.label') }}">
        <x-store.tabs :tabs="$tabs" :initial="$photosOnly && $ratingSummary ? 'reviews' : null" :folded="$sectionsFolded">
            @if ($description || $descriptionBlocks !== [])
                <x-store.tab-panel id="description" :title="__('product_page.tabs.description')" :heading="__('product_page.tabs.description_heading', ['name' => $name])">
                    @if ($descriptionHtml)
                        <x-store.prose>{{ \App\Services\Content\RichText::render($descriptionHtml) }}</x-store.prose>
                    @endif
                    @if ($descriptionBlocks !== [])
                        <div class="mt-stack min-w-0" data-description-blocks><x-store.content-blocks :blocks="$descriptionBlocks" :level="2" /></div>
                    @endif
                </x-store.tab-panel>
            @endif
            @if ($specifications !== [])
                <x-store.tab-panel id="specs" :title="__('store.specs.title')" :heading="__('product_page.tabs.specs_heading', ['name' => $name])">
                    <x-store.spec-table :rows="$specifications" :tabular="[__('store.specs.width'), __('store.specs.height')]" split />
                    <x-store.fabric-table :columns="$fabricTable['columns']" :rows="$fabricTable['rows']" class="pt-stack" />
                </x-store.tab-panel>
            @endif
            <x-store.tab-panel id="delivery" :title="__('storefront_states.delivery_tab')">
                <div class="type-body flex min-w-0 flex-col gap-stack" data-delivery-tab>
                    @if ($shippingNote !== null)
                        <p class="flex min-w-0 items-start gap-action text-text-strong" data-shipping-note><x-store.icon name="truck" size="md" class="text-text-muted" /><span class="min-w-0 break-words">{{ $shippingNote }}</span></p>
                    @endif
                    @if ($parcelFacts !== [])
                        <dl @class(['grid gap-px border border-border bg-border', 'sm:grid-cols-2' => count($parcelFacts) > 1]) data-product-parcel>
                            @foreach ($parcelFacts as $fact)
                                <div class="flex min-w-0 flex-col gap-title-desc-tight bg-surface p-card" data-product-fact="{{ $fact['key'] }}">
                                    <dt class="type-label break-words text-text-muted">{{ $fact['label'] }}</dt>
                                    <dd class="type-card-title break-words tabular-nums text-text-strong"><bdi>{{ $fact['value'] }}</bdi></dd>
                                </div>
                            @endforeach
                        </dl>
                    @endif
                    @if ($isMadeToMeasure)
                        <p class="max-w-prose border-s-2 border-border-emphasis ps-card" data-withdrawal-note>{{ __('store.wizard.withdrawal_exempt') }}</p>
                    @endif
                    @if ($deliveryLinks !== [])
                        <ul role="list" class="flex min-w-0 flex-wrap gap-x-group gap-y-title-desc">
                            @foreach ($deliveryLinks as $link)
                                <li class="min-w-0"><x-store.link :href="$link['url']" class="tap inline-flex items-center gap-1.5 underline">{{ $link['label'] }}<x-store.icon name="arrow-right" size="sm" /></x-store.link></li>
                            @endforeach
                        </ul>
                    @else
                        <p>{{ __('storefront_states.delivery_ask') }}</p>
                        <p><x-store.link :href="app(\App\Services\Routing\StorePages::class)->url('contact')" class="tap inline-flex items-center underline">{{ __('storefront_states.contact') }}</x-store.link></p>
                    @endif
                </div>
            </x-store.tab-panel>
            @if ($warranty !== [])
                <x-store.tab-panel id="warranty" :title="__('product_page.warranty.title')">
                    <x-store.product-warranty :rows="$warranty" :link="$warrantyLink" bare />
                </x-store.tab-panel>
            @endif
            @if ($certificates !== [])
                <x-store.tab-panel id="certificates" :title="__('eu_obligations.certificates')">
                    <x-store.certificates :certificates="$certificates" bare />
                </x-store.tab-panel>
            @endif
            @if ($hasLimits)
                <x-store.tab-panel id="limits" :title="__('wizard_details.limitations_title')">
                    <x-store.product-limits :text="$limitations" bare />
                </x-store.tab-panel>
            @endif
            @if ($hasSafety)
                <x-store.tab-panel id="safety" :title="__('eu_obligations.safety_title')">
                    <x-store.product-safety :warning="$safetyWarning" :notices="$safetyNotices" bare />
                </x-store.tab-panel>
            @endif
            @if ($faq !== [])
                <x-store.tab-panel id="faq" :title="__('seo.faq')">
                    <x-store.faq :items="$faq" :bare="true" />
                </x-store.tab-panel>
            @endif
            @if ($ratingSummary)
                <x-store.tab-panel id="reviews" :title="__('store.reviews.title')" :open="$photosOnly">
                    <livewire:store.product-reviews :product-id="$productId" :photos-only="$photosOnly" />
                </x-store.tab-panel>
            @endif
            <x-store.tab-panel id="questions" :title="__('product_page.tabs.questions')">
                <livewire:store.product-questions :product-id="$productId" />
            </x-store.tab-panel>
        </x-store.tabs>
    </section>

    @include('store.partials.related-links', ['type' => 'product', 'id' => $relatedSourceId])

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

    <x-slot:footer>
        <x-store.footer />
    </x-slot:footer>
</x-store.layout>
