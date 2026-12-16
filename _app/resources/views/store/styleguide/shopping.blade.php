@php
    $currency = $price->currencyCode;
    $exponent = $price->exponent;
    $money = static fn (int $minor): \App\ValueObjects\Money => \App\ValueObjects\Money::ofMinor($minor, $currency, $exponent);
    $clock = app(\App\Services\Localization\ShopClock::class)->now();
    $appliedLinks = [
        ['key' => 'colour', 'label' => 'Colour: White', 'url' => '#main'],
        ['key' => 'price', 'label' => 'Price: 1.000 to 3.000', 'url' => '#main'],
        ['key' => 'stock', 'label' => 'In stock only', 'url' => '#main'],
    ];
    $appliedButtons = [
        ['key' => 'colour', 'label' => 'Colour: White'],
        ['key' => 'mounting', 'label' => 'Mounting: Inside the window recess with a very long option name'],
    ];
    $sortOptions = ['' => 'Recommended', 'price-asc' => 'Price: Low to High', 'price-desc' => 'Price: High to Low', 'rating' => 'Top Rated', 'best-selling' => 'Best Selling', 'newest' => 'Newest'];
    $products = [
        ['name' => 'White Pleated Blind', 'url' => '#main', 'sku' => 'SKU-101', 'price' => $money(245000), 'compareAt' => $money(289000)],
        ['name' => 'Blackout Pleated Blind', 'url' => '#main', 'sku' => 'SKU-102', 'price' => $money(215000), 'rating' => '4.6', 'ratingCount' => 18],
        ['name' => 'Day and Night Pleated Blind with a Very Long Product Name', 'url' => '#main', 'sku' => 'SKU-103', 'price' => $money(182000)],
        ['name' => 'Cream Pleated Blind', 'url' => '#main', 'sku' => 'SKU-104', 'price' => $money(145000), 'badge' => 'New'],
        ['name' => 'Anthracite Pleated Blind', 'url' => '#main', 'sku' => 'SKU-105', 'price' => $money(199000)],
    ];
    $preserved = ['q' => 'blackout'];
    $singleStar = [5 => 3];
    $stars = [5 => 31, 4 => 12, 3 => 4, 2 => 1, 1 => 2];
    $starUrls = [5 => '#main', 4 => '#main', 3 => '#main', 2 => '#main', 1 => '#main'];
    $declinedActions = [['label' => 'Try again', 'href' => '#main', 'variant' => 'primary'], ['label' => 'Change payment method', 'href' => '#main', 'variant' => 'secondary']];
    $timedOutActions = [['label' => 'Change payment method', 'href' => '#main', 'variant' => 'secondary']];
    $steps = ['We prepare your blinds to your measurements.', 'You get an e-mail when the parcel is handed to the carrier.', 'Installation instructions are inside the box.'];
    $productReview = ['id' => 'sg-review', 'rating' => 4, 'title' => $products[0]['name'], 'body' => implode(' ', $steps), 'author' => 'A. K.', 'date' => '2026-12-01 09:15:00', 'reply' => $steps[2], 'photos' => [], 'locale' => app()->getLocale(), 'choices' => [$appliedButtons[0]['label'], $appliedButtons[1]['label']], 'edited' => false];
    $documents = [['label' => 'Order summary', 'url' => '#main'], ['label' => 'Pre-information form', 'url' => '#main']];
@endphp

<div class="flex flex-col gap-12" data-styleguide-shopping>
    <section class="flex flex-col gap-6" aria-labelledby="sg-applied-filters">
        <h3 id="sg-applied-filters" class="heading-card">Applied filters</h3>
        <p class="text-sm text-text-body">Active filters as removable chips with Clear all and a polite count. Link chips work without scripts; button chips call the page action. Focus: every chip and Clear all show the focus ring. Empty: only the hidden status line remains.</p>
        <div class="specimens max-w-2xl">
            <x-store.applied-filters :filters="$appliedLinks" clear-url="#main" />
            <x-store.applied-filters :filters="$appliedButtons" clear-action="clearFilters" remove-action="removeFilter" />
            <x-store.applied-filters :filters="[]" />
            <div class="max-w-xs"><x-store.applied-filters :filters="$appliedLinks" clear-url="#main" /></div>
        </div>
    </section>

    <section class="flex flex-col gap-6" aria-labelledby="sg-result-count">
        <h3 id="sg-result-count" class="heading-card">Result count and sort</h3>
        <p class="text-sm text-text-body">One announced sentence for the count (all, partial, none, loading) and a native select inside a GET form for the order (default, preserved query, disabled; without scripts a Sort button appears).</p>
        <div class="specimens max-w-xl">
            <x-store.result-count :total="1248" />
            <x-store.result-count :shown="24" :total="1248" />
            <x-store.result-count :total="1" />
            <x-store.result-count :total="0" />
            <x-store.result-count :shown="24" :total="1248" :loading="true" />
            <x-store.sort-select action="#main" :options="$sortOptions" selected="" />
            <x-store.sort-select name="order" action="#main" :options="$sortOptions" selected="price-asc" :preserve="$preserved" />
            <x-store.sort-select name="locked" action="#main" :options="$sortOptions" selected="" :disabled="true" />
        </div>
    </section>

    <section class="flex flex-col gap-6" aria-labelledby="sg-product-section">
        <h3 id="sg-product-section" class="heading-card">Product section</h3>
        <p class="text-sm text-text-body">Heading plus cards for featured, related, complementary and recently viewed products; a grid or a keyboard-focusable scroller; a list with no product draws nothing (the last specimen is empty on purpose).</p>
        <div class="specimens">
            <x-store.product-section variant="featured" :products="array_slice($products, 0, 4)" more-url="#main" />
            <x-store.product-section variant="related" :products="array_slice($products, 0, 3)" layout="scroller" />
            <x-store.product-section variant="complementary" :products="array_slice($products, 1, 2)" />
            <x-store.product-section variant="recently-viewed" :products="$products" layout="scroller" title="Recently viewed on this device" />
            <x-store.product-section variant="related" :products="[]" />
        </div>
    </section>

    <section class="flex flex-col gap-6" aria-labelledby="sg-unit-price">
        <h3 id="sg-unit-price" class="heading-card">Unit price and promo terms</h3>
        <p class="text-sm text-text-body">Price per base unit for made-to-measure products, and a disclosure with campaign validity on the shop calendar, the minimum basket and the lowest price of the last days. Each term line is optional; a campaign with none draws nothing.</p>
        <div class="specimens max-w-xl">
            <x-store.unit-price :amount="$money(125000)" />
            <x-store.unit-price :amount="$money(125000)" unit="m2" :show-basis="true" />
            <x-store.unit-price :amount="$money(8900)" unit="metre" />
            <x-store.unit-price :amount="$money(1500)" unit="piece" />
            <x-store.promo-terms :valid-from="$clock->subDays(3)" :valid-until="$clock->addDays(10)" :minimum-basket="$money(300000)" :lowest-price="$money(219000)" :conditions="['Cannot be combined with other campaigns.']" :open="true" />
            <x-store.promo-terms :valid-until="$clock->addDays(2)" />
            <x-store.promo-terms :valid-from="$clock->addDays(5)" :valid-until="$clock->addDays(15)" :minimum-basket="$money(150000)" />
            <x-store.promo-terms :valid-from="$clock->subDays(30)" :valid-until="$clock->subDays(1)" :lowest-price="$money(199000)" :lowest-price-days="30" />
            <x-store.promo-terms />
        </div>
    </section>

    <section class="flex flex-col gap-6" aria-labelledby="sg-added-to-cart">
        <h3 id="sg-added-to-cart" class="heading-card">Added to cart confirmation</h3>
        <p class="text-sm text-text-body">The panel after Add to cart: success (polite status) with product, variant, quantity, subtotal and three next steps; success with the minimum; the failure (assertive alert) with Try again; a long product name.</p>
        <div class="specimens max-w-md">
            <x-store.added-to-cart-confirmation name="White Pleated Blind" variant-summary="120 x 180 cm, inside the recess, chain on the right" :quantity="2" :subtotal="$money(490000)" cart-url="#main" checkout-url="#main" continue-url="#main" />
            <x-store.added-to-cart-confirmation name="Cream Pleated Blind" cart-url="#main" checkout-url="#main" continue-action="closeConfirmation" />
            <x-store.added-to-cart-confirmation state="error" name="Blackout Pleated Blind" retry-action="addToCart" continue-url="#main" />
            <x-store.added-to-cart-confirmation name="Day and Night Pleated Blind with a Very Long Product Name That Needs Two Lines" variant-summary="Fabric: Anthracite" :quantity="1" :subtotal="$money(182000)" cart-url="#main" checkout-url="#main" />
        </div>
    </section>

    <section class="flex flex-col gap-6" aria-labelledby="sg-rating-distribution">
        <h3 id="sg-rating-distribution" class="heading-card">Rating distribution</h3>
        <p class="text-sm text-text-body">Five rows with a drawn bar, the count and the share; rows are links that filter by star (a row with no review is plain text); a selected row and Show all ratings; no reviews yet.</p>
        <div class="specimens max-w-md">
            <x-store.rating-distribution :counts="$stars" average="4.6" :urls="$starUrls" />
            <x-store.rating-distribution :counts="$stars" average="4.6" :urls="$starUrls" :selected="4" clear-url="#main" />
            <x-store.rating-distribution :counts="$singleStar" average="5" :urls="$starUrls" />
            <x-store.rating-distribution :counts="[]" />
        </div>
    </section>

    <section class="flex flex-col gap-6" aria-labelledby="sg-review-summary">
        <h3 id="sg-review-summary" class="heading-card">Review summary and product review</h3>
        <p class="text-sm text-text-body">The summary variant of a product page: rows filter the reviews in place through a Livewire action (toggle buttons, no address); the chosen row is dark with a cross; rows that cannot change the list stay plain. Below it the verified seal and one review.</p>
        <div class="specimens max-w-md">
            <x-store.rating-distribution variant="summary" :counts="$stars" average="4.6" action="showStars" :photos="3" photos-action="togglePhotos" />
            <x-store.rating-distribution variant="summary" :counts="$stars" average="4.6" action="showStars" :selected="4" :photos="3" photos-action="togglePhotos" />
            <x-store.rating-distribution variant="summary" :counts="$singleStar" average="5" action="showStars" />
        </div>
        <div class="specimens">
            <x-store.verified-mark />
            <x-store.product-review :review="$productReview" :reply-author="app(\App\Settings\GeneralSettings::class)->brand_name" />
        </div>
    </section>

    <section class="flex flex-col gap-6" aria-labelledby="sg-submit-button">
        <h3 id="sg-submit-button" class="heading-card">Submit button</h3>
        <p class="text-sm text-text-body">Pattern for any form that must not be sent twice (checkout, payment, order). Plain form: the first click locks it (aria-busy, aria-disabled, spinner) and a second click is ignored; try it below, reload to reset. Livewire form: pass target, the button is disabled while that action runs. The server also holds an idempotency key.</p>
        <div class="specimens max-w-md">
            <form method="post" action="#main" x-data x-on:submit.prevent class="flex flex-col gap-2">
                <x-store.submit-button id="sg-submit-plain" :hint="true">Place order</x-store.submit-button>
            </form>
            <form method="post" action="#main" x-data x-on:submit.prevent class="flex flex-col gap-2">
                <x-store.submit-button id="sg-submit-livewire" target="placeOrder">Place order</x-store.submit-button>
            </form>
            <div class="flex flex-col gap-2" data-submit-locked-specimen>
                <x-store.button type="button" size="lg" aria-disabled="true" aria-busy="true"><x-store.spinner size="size-4" /><span>Place order</span></x-store.button>
                <p class="text-xs text-text-muted">Locked state (static): aria-disabled, aria-busy and the spinner.</p>
            </div>
            <form method="post" action="#main" x-data x-on:submit.prevent class="flex flex-col gap-2">
                <x-store.submit-button id="sg-submit-secondary" variant="dark" size="md">Pay by bank transfer</x-store.submit-button>
            </form>
        </div>
    </section>

    <section class="flex flex-col gap-6" aria-labelledby="sg-payment-states">
        <h3 id="sg-payment-states" class="heading-card">Payment states and session</h3>
        <p class="text-sm text-text-body">Processing, verifying and 3-D Secure redirect are polite and busy; declined, timed out and an expired session are assertive with actions. Declined with the bank reason, a custom message, and no actions.</p>
        <div class="specimens max-w-xl">
            <x-store.payment-state-panel state="processing" />
            <x-store.payment-state-panel state="verifying" />
            <x-store.payment-state-panel state="redirecting" />
            <x-store.payment-state-panel state="declined" reason="Insufficient funds" :actions="$declinedActions" />
            <x-store.payment-state-panel state="declined" message="Your card is not enabled for online payments. Ask your bank to enable it or use another card." />
            <x-store.payment-state-panel state="timed_out" :actions="$timedOutActions" />
            <x-store.session-expired-panel restore-url="#main" sign-in-url="#main" />
            <x-store.session-expired-panel />
        </div>
    </section>

    <section class="flex flex-col gap-6" aria-labelledby="sg-return-guard">
        <h3 id="sg-return-guard" class="heading-card">Return guard notice</h3>
        <p class="text-sm text-text-body">Shown on the payment screen. With guard the browser also asks before the page is left; the styleguide leaves it off so this page stays free to leave.</p>
        <div class="specimens max-w-xl">
            <x-store.return-guard-notice return-url="#main" />
            <x-store.return-guard-notice />
        </div>
    </section>

    <section class="flex flex-col gap-6" aria-labelledby="sg-order-confirmation">
        <h3 id="sg-order-confirmation" class="heading-card">Order confirmation summary</h3>
        <p class="text-sm text-text-body">The order received blocks: number, confirmation e-mail note, next steps, delivery estimate and documents; the minimal form without e-mail, steps, estimate or documents. Not wired into the thank-you page yet.</p>
        <div class="specimens max-w-xl">
            <x-store.order-confirmation-summary number="PP-2026-000123" email="customer@example.com" :next-steps="$steps" delivery-estimate="Expected between 14.12.2026 and 18.12.2026" :documents="$documents" />
            <x-store.order-confirmation-summary number="PP-2026-000124" />
        </div>
    </section>
</div>
