@php
    $longProduct = ['id' => 'sg-l-cmp', 'name' => $long['title'].' '.$long['code'], 'url' => '/_styleguide/#main'];
    $longMark = [['image' => $sampleImage, 'alt' => $long['title']]];
    $sgCommerceProducts = [['name' => $long['title'], 'url' => '#main', 'sku' => $long['code'], 'price' => $big], ['name' => $long['word'], 'url' => '#main', 'price' => $bigBefore]];
    $sgCommerceCategories = [['name' => $long['word'], 'url' => '#main', 'image' => null], ['name' => $long['title'], 'url' => '#main', 'image' => null]];
    $sgCommerceCategories2 = [['label' => $long['word'], 'name' => $long['word'], 'url' => '#main', 'active' => true], ['label' => $long['title'], 'name' => $long['title'], 'url' => '#main', 'active' => false]];
    $sgCommerceValues = [['value' => 'sg-l-a', 'label' => $long['word'], 'hex' => null, 'selected' => true, 'count' => 1234567, 'disabled' => false], ['value' => 'sg-l-b', 'label' => $long['code'], 'hex' => null, 'selected' => false, 'count' => 0, 'disabled' => true]];
    $sgCommerceFilters = [['key' => 'a', 'label' => $long['title'], 'url' => '#main'], ['key' => 'b', 'label' => $long['code'], 'url' => '#main']];
    $sgCommerceFilters2 = ['categories' => ['a' => $long['word']], 'colours' => ['white' => $long['title']], 'category' => '', 'state' => new \App\Services\Catalog\Listing\ListingState(), 'active' => true];
    $sgCommerceSuggestions = [['label' => $long['code'], 'url' => '#main']];
    $sgCommerceRecent = [['label' => $long['title'], 'url' => '#main']];
    $sgCommerceProducts2 = [['title' => $long['title'], 'url' => '#main', 'image' => null, 'price' => $amount]];
    $sgCommerceHelp = ['popular' => [['name' => $long['word'], 'url' => '#main'], ['name' => $long['code'], 'url' => '#main']], 'products' => [], 'whatsapp' => '#main', 'phone' => ['label' => $long['label'], 'url' => '#main'], 'email' => null];
    $sgCommerceSuggestions2 = [['name' => $long['word'], 'url' => '#main']];
    $sgCommercePaginator = new \Illuminate\Pagination\LengthAwarePaginator([], 1234567, 10, 61728, ['path' => '/_styleguide/']);
    $sgCommerceRows = [$long['title'] => $long['text'], $long['word'] => $long['code']];
    $sgCommerceColumns = ['fabric' => $long['word'], 'light' => $long['label']];
    $sgCommerceRows2 = [['fabric' => $long['code'], 'light' => $long['title']]];
    $sgCommerceOption = new \App\Models\Option(['value_key' => $long['code'], 'is_wet_area_suitable' => true, 'light_transmission_key' => \App\Enums\LightTransmission::cases()[0]]);
    $sgCommerceHelp2 = ['id' => 'sg-l', 'name' => $long['title'], 'text' => $long['text'].' '.$long['code'], 'drawing' => null, 'clearance' => $long['title'], 'minimum' => 1234567, 'short' => true];
    $sgCommerceOffer = ['days' => 365, 'maxUnits' => 1234567, 'terms' => $long['text'].' '.$long['code']];
    $sgCommerceLimits = [['dimension' => $long['word'], 'minimum' => '1.234.567 mm', 'maximum' => '7.654.321 mm']];
    $sgCommerceNotices = [['key' => 'sg-l', 'text' => $long['text'].' '.$long['code'], 'url' => '#main']];
    $sgCommerceRows3 = array_map(static fn (\App\Enums\WarrantyComponent $component): array => ['component' => $component, 'months' => 120], \App\Enums\WarrantyComponent::cases());
    $sgCommerceCertificates = [['name' => $long['title'], 'url' => '#main'], ['name' => $long['code'], 'url' => '#main']];
    $sgCommerceNotice = ['image' => $sampleImage, 'alt' => $long['title']];
    $sgCommerceItems = [['icon' => 'truck', 'label' => $long['word'], 'text' => $long['text']], ['icon' => 'phone', 'label' => $long['code'], 'text' => null]];
    $sgCommerceCounts = [5 => 1234567, 4 => 7654321, 1 => 1];
    $sgCommerceUrls = [5 => '#main', 4 => '#main'];
    $sgCommerceReview = ['rating' => 5, 'author' => $long['name'], 'date' => '2026-12-01', 'locale' => 'de', 'body' => $long['text'].' '.$long['code'], 'edited' => true];
    $sgCommerceProductReview = ['id' => 'sg-l-review', 'rating' => 4, 'title' => $long['title'], 'body' => $long['text'].' '.$long['code'], 'author' => $long['name'], 'date' => '2026-12-01', 'reply' => $long['text'], 'photos' => [], 'locale' => 'de', 'choices' => [$long['word'].': '.$long['title']], 'edited' => true];
    $sgCommerceOffers = [['id' => 1, 'title' => $long['title'], 'body' => $long['text'], 'url' => '#main', 'discount' => '50']];
    $sgCommerceRows4 = [['title' => $long['title'], 'amount' => $amount], ['title' => $long['code'], 'amount' => null]];
    $sgCommerceIssues = [['message' => $long['error'], 'url' => '#main']];
    $sgCommerceRows5 = [['label' => $long['title'], 'value' => $amount], ['label' => $long['code'], 'value' => '-'.$amount, 'tone' => 'success'], ['label' => $long['word'], 'value' => $amount, 'total' => true]];
    $sgCommerceRows6 = [['label' => $long['word'], 'value' => $amount]];
    $sgCommerceActions = [$act + ['variant' => 'primary']];
    $sgCommerceSteps = [['label' => $long['title'], 'state' => 'complete', 'at' => '2026-12-01 09:15:00', 'note' => $long['text']], ['label' => $long['word'], 'state' => 'current', 'at' => '2026-12-02 09:15:00']];
    $sgCommerceChannels = [['url' => '#main', 'label' => $long['email']]];
    $sgCommerceOptions = [['label' => $long['word'], 'values' => [$long['code']]]];
    $sgCommerceCompared = [$longProduct, ['id' => 'sg-l-cmp-b', 'name' => $long['word'], 'url' => '#main']];
    $sgCommerceRows7 = [['label' => $long['word'], 'values' => [$long['code'], $long['word']]], ['label' => $long['title'], 'values' => [$amount, $amount]]];
@endphp
<div class="sg-long" data-specimen="long" data-specimen-of="product-card" id="sg-l-product-card" lang="{{ $german }}">
    <x-store.product-card :name="$long['title']" url="#main" :sku="$long['code']" :price="$big" :compare-at="$bigBefore" :from-price="true" size="{{ $long['label'] }}" :badge="$long['word']" :rating="4.8" :rating-count="1234567" />
    <x-store.product-card :name="$long['code']" url="#main" :price="$big" :in-stock="false" notify-url="#main" layout="list" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="product-section" id="sg-l-product-section" lang="{{ $german }}">
    <x-store.product-section variant="related" layout="scroller" :title="$long['title']" more-url="#main" :products="$sgCommerceProducts" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="category-card" id="sg-l-category-card" lang="{{ $german }}">
    <x-store.category-card :name="$long['word']" url="#main" number="1234567" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="subcategory-tiles" id="sg-l-subcategory-tiles" lang="{{ $german }}">
    <x-store.subcategory-tiles :categories="$sgCommerceCategories" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="category-sheet" id="sg-l-category-sheet" lang="{{ $german }}">
    <x-store.button variant="secondary" x-data x-on:click="$dispatch('open-sg-l-categories')">{{ $long['title'] }}</x-store.button>
    <x-store.category-sheet name="sg-l-categories" :categories="$sgCommerceCategories2" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="badge" id="sg-l-badge" lang="{{ $german }}">
    <x-store.badge variant="new">{{ $long['word'] }}</x-store.badge>
    <x-store.badge variant="made-to-measure">{{ $long['code'] }}</x-store.badge>
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="price" id="sg-l-price" lang="{{ $german }}">
    <x-store.price :amount="$big" :compare-at="$bigBefore" size="lg" :suffix="$long['label']" />
    <x-store.price :amount="$big" :starting-from="true" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="unit-price" id="sg-l-unit-price" lang="{{ $german }}">
    <x-store.unit-price :amount="$big" unit="m2" :show-basis="true" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="promo-terms" id="sg-l-promo-terms" lang="{{ $german }}">
    <x-store.promo-terms :valid-until="app(\App\Services\Localization\ShopClock::class)->now()->addDays(10)" :minimum-basket="$big" :lowest-price="$bigBefore" :conditions="[$long['text'], $long['code']]" :open="true" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="stock-line" id="sg-l-stock-line" lang="{{ $german }}">
    <x-store.stock-line :shipping-text="$long['title']" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="production-line" id="sg-l-production-line" lang="{{ $german }}">
    <x-store.production-line :days="1234567" :estimated-date="$long['label']" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="delivery-estimate" id="sg-l-delivery-estimate">
    <x-store.delivery-estimate :min-days="30" :max-days="45" :production-days="60" :delay-days="14" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="free-shipping-progress" id="sg-l-free-shipping-progress">
    <x-store.free-shipping-progress :threshold-minor="234567890" :current-minor="123456789" :currency="$price->currencyCode" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="option-pill" id="sg-l-option-pill" lang="{{ $german }}">
    <x-store.option-pill :selected="true">{{ $long['title'] }}</x-store.option-pill>
    <x-store.option-pill :disabled="true" :reason="$long['text']">{{ $long['code'] }}</x-store.option-pill>
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="option-card" id="sg-l-option-card" lang="{{ $german }}">
    <x-store.option-card :name="$long['word']" :description="$long['text']" :effect="'+'.$amount" :colour="$swatchGrey" :selected="true" />
    <x-store.option-card :name="$long['code']" :sold-out="true" :disabled="true" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="swatch" id="sg-l-swatch" lang="{{ $german }}">
    <x-store.swatch :label="$long['title']" :color="$swatchWhite" :selected="true"><span class="type-caption">+{{ $amount }}</span></x-store.swatch>
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="quantity" id="sg-l-quantity" lang="{{ $german }}">
    <x-store.quantity :quantity="99" :max="99" :item-name="$long['title']" />
    <x-store.quantity :quantity="1" :compact="true" :item-name="$long['code']" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="filter-group" id="sg-l-filter-group" lang="{{ $german }}">
    <x-store.filter-group :label="$long['title']" :collapsible="true"><x-store.checkbox name="sg-l-filter" value="a" :label="$long['code']" :count="1234567" /></x-store.filter-group>
    <x-store.filter-group :label="$long['title']" :collapsible="true" :count="2" clear="clearGroup('features')"><x-store.facet-values facet="features" variant="panel" :values="$sgCommerceValues" /></x-store.filter-group>
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="facet-values" id="sg-l-facet-values" lang="{{ $german }}">
    <x-store.facet-values facet="features" :values="$sgCommerceValues" />
    <x-store.facet-values facet="features" variant="panel" :fold-after="1" :values="[...$sgCommerceValues, ...$sgCommerceValues, ...$sgCommerceValues]" />
    <x-store.facet-values facet="color" variant="panel" :values="[['value' => 'sg-l-c', 'label' => $long['word'], 'hex' => $swatchWhite ?? null, 'selected' => true, 'count' => 1234567, 'disabled' => false], ['value' => 'sg-l-d', 'label' => $long['code'], 'hex' => $swatchGrey ?? null, 'selected' => false, 'count' => 0, 'disabled' => true]]" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="applied-filters" id="sg-l-applied-filters" lang="{{ $german }}">
    <x-store.applied-filters :filters="$sgCommerceFilters" clear-url="#main" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="result-count" id="sg-l-result-count">
    <x-store.result-count :shown="1234567" :total="7654321" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="sort-select" id="sg-l-sort-select" lang="{{ $german }}">
    <x-store.sort-select name="sg-l-sort" action="#main" :options="$options" selected="a" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="search-filters" id="sg-l-search-filters" lang="{{ $german }}">
    <x-store.search-filters :filters="$sgCommerceFilters2" category-param="category" :query="$long['code']" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="search-suggestions" id="sg-l-search-suggestions" lang="{{ $german }}">
    <x-store.search-suggestions id="sg-l-suggest" query="plise" :suggestions="$sgCommerceSuggestions" :recent="$sgCommerceRecent" :products="$sgCommerceProducts2" all-url="#main" />
</div>
@php($sgLongOption = ['name' => $long['title'], 'url' => '#main', 'image' => null, 'price' => $long['code'], 'inStock' => true])
<div class="sg-long" data-specimen="long" data-specimen-of="search-option" id="sg-l-search-option" lang="{{ $german }}">
    <ul role="listbox" aria-label="{{ $long['title'] }}">
        <li role="presentation"><x-store.search-option id="sg-l-option" :item="$sgLongOption" :product="true" /></li>
    </ul>
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="search-help" id="sg-l-search-help" lang="{{ $german }}">
    <x-store.search-help :help="$sgCommerceHelp" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="empty-results" id="sg-l-empty-results" lang="{{ $german }}">
    <x-store.empty-results :query="$long['code']" :suggestions="$sgCommerceSuggestions2" reset-url="#main" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="pagination" id="sg-l-pagination">
    <x-store.pagination :paginator="$sgCommercePaginator" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="load-more" id="sg-l-load-more">
    <x-store.load-more id="sg-l-more" :shown="1234567" :total="7654321" next-url="#main" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="gallery" id="sg-l-gallery" lang="{{ $german }}">
    <x-store.gallery :images="$images" :product-name="$long['title']" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="product-media" id="sg-l-product-media" lang="{{ $german }}">
    <x-store.product-media :name="$long['word']" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="zoomable" id="sg-l-zoomable" lang="{{ $german }}">
    <x-store.zoomable :picture="$sampleImage" :alt="$long['title']" class="w-32" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="responsive-image" id="sg-l-responsive-image" lang="{{ $german }}">
    <x-store.responsive-image :image="$sampleImage" :alt="$long['title']" sizes="96px" class="size-24 border border-border" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="image-fallback" id="sg-l-image-fallback" lang="{{ $german }}">
    <x-store.image-fallback :alt="$long['title'].' '.$long['code']" :broken="true" ratio="aspect-square" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="spec-table" id="sg-l-spec-table" lang="{{ $german }}">
    <x-store.spec-table :rows="$sgCommerceRows" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="fabric-table" id="sg-l-fabric-table" lang="{{ $german }}">
    <x-store.fabric-table :columns="$sgCommerceColumns" :rows="$sgCommerceRows2" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="fabric-facts" id="sg-l-fabric-facts" lang="{{ $german }}">
    <x-store.fabric-facts :option="$sgCommerceOption" locale="en" :picture="$sampleImage" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="measure-help" id="sg-l-measure-help" lang="{{ $german }}">
    <x-store.measure-help :help="$sgCommerceHelp2" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="measure-guarantee" id="sg-l-measure-guarantee" lang="{{ $german }}">
    <x-store.measure-guarantee :offer="$sgCommerceOffer" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="measure-responsibility" id="sg-l-measure-responsibility">
    <x-store.measure-responsibility />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="blind-preview" id="sg-l-blind-preview" lang="{{ $german }}">
    <x-store.blind-preview :width-mm="999999" :height-mm="999999" :fabric="$long['title']" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="size-guide" id="sg-l-size-guide" lang="{{ $german }}">
    <x-store.size-guide name="sg-l-size-guide" :limits="$sgCommerceLimits"><p class="type-body">{{ $long['text'] }}</p></x-store.size-guide>
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="product-limits" id="sg-l-product-limits" lang="{{ $german }}">
    <x-store.product-limits :text="$long['text'].' '.$long['code']" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="product-safety" id="sg-l-product-safety" lang="{{ $german }}">
    <x-store.product-safety :warning="$long['text']" :notices="$sgCommerceNotices" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="product-warranty" id="sg-l-product-warranty">
    <x-store.product-warranty :rows="$sgCommerceRows3" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="certificates" id="sg-l-certificates" lang="{{ $german }}">
    <x-store.certificates :certificates="$sgCommerceCertificates" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="guarantee-notice" id="sg-l-guarantee-notice" lang="{{ $german }}">
    <x-store.guarantee-notice :notice="$sgCommerceNotice" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="sample-dispatch" id="sg-l-sample-dispatch">
    <x-store.sample-dispatch />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="trust-badges" id="sg-l-trust-badges" lang="{{ $german }}">
    <x-store.trust-badges layout="grid" :items="$sgCommerceItems" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="payment-marks" id="sg-l-payment-marks" lang="{{ $german }}">
    <x-store.payment-marks :marks="$longMark" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="rating-distribution" id="sg-l-rating-distribution">
    <x-store.rating-distribution :counts="$sgCommerceCounts" average="4.9" :urls="$sgCommerceUrls" :selected="5" clear-url="#main" />
    <x-store.rating-distribution variant="summary" :counts="$sgCommerceCounts" average="4.9" action="showStars" :selected="5" :photos="1234567" photos-action="togglePhotos" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="verified-mark" id="sg-l-verified-mark" lang="{{ $german }}">
    <x-store.verified-mark :label="$long['title']" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="product-review" id="sg-l-product-review" lang="{{ $german }}">
    <x-store.product-review :review="$sgCommerceProductReview" :reply-author="$long['word']" />
</div>
<div class="sg-long on-inverse bg-surface-inverse p-4" data-specimen="long" data-specimen-of="google-rating" id="sg-l-google-rating">
    <x-store.google-rating />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="store-rating" id="sg-l-store-rating">
    <x-store.store-rating />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="store-review-card" id="sg-l-store-review-card" lang="{{ $german }}">
    <x-store.store-review-card :review="$sgCommerceReview" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="saved-configurations" id="sg-l-saved-configurations">
    <x-store.saved-configurations />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="keep-configuration" id="sg-l-keep-configuration" lang="{{ $german }}">
    <x-store.keep-configuration :name="$long['title']" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="recently-viewed" id="sg-l-recently-viewed">
    <p class="type-caption">The products this browser opened lately; the block stays empty until a product page was visited and the setting allows it.</p>
    <x-store.recently-viewed />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="offer-list" id="sg-l-offer-list" lang="{{ $german }}">
    <x-store.offer-list placement="sg-long" :offers="$sgCommerceOffers" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="discount-rows" id="sg-l-discount-rows" lang="{{ $german }}">
    <x-store.discount-rows :rows="$sgCommerceRows4" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="cart-line" id="sg-l-cart-line" lang="{{ $german }}">
    <x-store.cart-line :name="$long['title']" href="#main" :picture="config('store.theme_color')" :meta="[$long['code'], $long['label']]" :choices="[$long['title']]" :unit-price="$amount" :total="$amount" :issues="$sgCommerceIssues">
        <x-slot:notice><p>{{ $long['text'] }}</p></x-slot:notice>
        <x-slot:quantity><x-store.quantity :quantity="99" :compact="true" :item-name="$long['word']" /></x-slot:quantity>
        <x-slot:actions><x-store.button variant="ghost" size="sm">{{ $long['label'] }}</x-store.button></x-slot:actions>
    </x-store.cart-line>
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="line-picture" id="sg-l-line-picture">
    <x-store.line-picture :colour="$swatchGrey" />
    <x-store.line-picture :picture="$sampleImage" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="line-choices" id="sg-l-line-choices" lang="{{ $german }}">
    <x-store.line-choices :choices="[$long['title'], $long['code']]" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="summary-list" id="sg-l-summary-list" lang="{{ $german }}">
    <x-store.summary-list :rows="$sgCommerceRows5" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="order-summary" id="sg-l-order-summary" lang="{{ $german }}">
    <x-store.order-summary :title="$long['title']" :rows="$sgCommerceRows6" :total-label="$long['label']" :total="$amount" :collapsible="true">
        <x-slot:items><x-store.cart-line variant="summary" :name="$long['title']" :total="$amount" /></x-slot:items>
        <x-slot:footer><x-store.button size="lg">{{ $long['title'] }}</x-store.button></x-slot:footer>
    </x-store.order-summary>
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="cart-removed" id="sg-l-cart-removed" lang="{{ $german }}">
    <x-store.cart-removed :name="$long['title']" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="empty-cart-actions" id="sg-l-empty-cart-actions">
    <x-store.empty-cart-actions />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="added-to-cart-confirmation" id="sg-l-added-to-cart-confirmation" lang="{{ $german }}">
    <x-store.added-to-cart-confirmation :name="$long['title']" :variant-summary="$long['code']" :quantity="99" :subtotal="$big" cart-url="#main" checkout-url="#main" continue-url="#main" :announce="false" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="checkout-stage" id="sg-l-checkout-stage" lang="{{ $german }}">
    <x-store.checkout-stage number="5" :title="$long['title']"><p class="type-body">{{ $long['text'] }}</p></x-store.checkout-stage>
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="payment-state-panel" id="sg-l-payment-state-panel" lang="{{ $german }}">
    <x-store.payment-state-panel state="declined" :message="$long['text']" :reason="$long['code']" :actions="$sgCommerceActions" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="session-expired-panel" id="sg-l-session-expired-panel">
    <x-store.session-expired-panel restore-url="#main" sign-in-url="#main" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="return-guard-notice" id="sg-l-return-guard-notice">
    <x-store.return-guard-notice return-url="#main" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="order-confirmation-summary" id="sg-l-order-confirmation-summary" lang="{{ $german }}">
    <x-store.order-confirmation-summary :number="$long['code']" :email="$long['email']" :next-steps="[$long['text']]" :delivery-estimate="$long['title']" :documents="[$link]" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="order-timeline" id="sg-l-order-timeline" lang="{{ $german }}">
    <x-store.order-timeline :steps="$sgCommerceSteps" :carrier="$long['title']" :tracking-number="$long['code']" tracking-url="https://example.com/track" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="withdrawal-statement" id="sg-l-withdrawal-statement" lang="{{ $german }}">
    <x-store.withdrawal-statement :lines="[]" :step="2" :pieces="[]" :number="$long['code']" :email="$long['email']" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="unserved-country-contact" id="sg-l-unserved-country-contact" lang="{{ $german }}">
    <x-store.unserved-country-contact :message="$long['text']" :channels="$sgCommerceChannels" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="wizard-step" id="sg-l-wizard-step" lang="{{ $german }}">
    <div x-data="wizardSteps('sg-long')">
        <x-store.wizard-step :index="0" key="sg-l-step" :title="$long['title']" :summary="$long['code']" :last="true"><p class="type-body">{{ $long['text'] }}</p></x-store.wizard-step>
    </div>
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="sticky-cta" id="sg-l-sticky-cta" data-contain lang="{{ $german }}">
    <x-store.sticky-cta :price="$amount" :label="$long['title']" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="bottom-bar" id="sg-l-bottom-bar" data-contain lang="{{ $german }}">
    <x-store.bottom-bar :label="$long['title']" class="static!" :hide-at-lg="false">
        <span class="type-price-lg">{{ $amount }}</span>
        <x-slot:actions><x-store.button size="lg">{{ $long['title'] }}</x-store.button></x-slot:actions>
    </x-store.bottom-bar>
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="quick-view" id="sg-l-quick-view" lang="{{ $german }}">
    <x-store.quick-view name="sg-l-quick" :product-name="$long['title']" url="#main" :price="$big" :compare-at="$bigBefore" :options="$sgCommerceOptions"><x-store.button>{{ $long['label'] }}</x-store.button></x-store.quick-view>
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="quick-view-body" id="sg-l-quick-view-body" lang="{{ $german }}">
    <x-store.quick-view-body :heading="$long['title']" :product-name="$long['title']" url="#main" :price="$big" :notes="[$long['text']]" :summary="$long['code']" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="quick-view-button" id="sg-l-quick-view-button" lang="{{ $german }}">
    <x-store.quick-view-button product="01HZZZZZZZZZZZZZZZZZZZZZZZ" :name="$long['title']" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="compare-toggle" id="sg-l-compare-toggle" lang="{{ $german }}">
    <x-store.compare-toggle :id="$longProduct['id']" :name="$longProduct['name']" :url="$longProduct['url']" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="compare-bar" id="sg-l-compare-bar" data-contain>
    <x-store.compare-bar url="#main" class="static!" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="compare-table" id="sg-l-compare-table" lang="{{ $german }}">
    <x-store.compare-table :products="$sgCommerceCompared" :rows="$sgCommerceRows7" />
</div>
