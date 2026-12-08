@php
    $currency = $price->currencyCode;
    $limits = [
        ['dimension' => 'Width', 'minimum' => '200 mm', 'maximum' => '2400 mm'],
        ['dimension' => 'Height', 'minimum' => '200 mm', 'maximum' => '3000 mm'],
    ];
    $timelineSteps = [
        ['label' => 'Order received', 'state' => 'complete', 'at' => '2026-12-01 09:15:00'],
        ['label' => 'In production', 'state' => 'complete', 'at' => '2026-12-02 08:00:00', 'note' => 'Cut to your measurements'],
        ['label' => 'Handed to the carrier', 'state' => 'current', 'at' => '2026-12-04 10:30:00'],
        ['label' => 'Delivered', 'state' => 'upcoming'],
    ];
    $failedSteps = [
        ['label' => 'Order received', 'state' => 'complete', 'at' => '2026-12-01 09:15:00'],
        ['label' => 'Delivery attempt', 'state' => 'failed', 'at' => '2026-12-03 14:00:00', 'note' => 'Nobody was at the address'],
        ['label' => 'Delivered', 'state' => 'upcoming'],
    ];
    $quickOptions = [
        ['label' => 'Fabric', 'values' => ['White', 'Cream', 'Anthracite']],
        ['label' => 'Mounting', 'values' => ['Inside', 'Outside']],
    ];
    $compareProducts = [
        ['id' => 'cmp-a', 'name' => 'White Pleated Blind', 'url' => '/_styleguide/#main'],
        ['id' => 'cmp-b', 'name' => 'Blackout Pleated Blind', 'url' => '/_styleguide/#main'],
        ['id' => 'cmp-c', 'name' => 'Day and Night Pleated Blind with a Very Long Product Name', 'url' => '/_styleguide/#main'],
        ['id' => 'cmp-d', 'name' => 'Cream Pleated Blind', 'url' => '/_styleguide/#main'],
    ];
    $compareRows = [
        ['label' => 'Fabric weight', 'values' => ['90 g/m²', '240 g/m²', '120 g/m²']],
        ['label' => 'Light blocking', 'values' => ['Filtering', 'Blackout', 'Filtering']],
        ['label' => 'Warranty', 'values' => ['2 years', '2 years', '2 years']],
        ['label' => 'Starting price', 'values' => ['1.450', '2.150', '1.820']],
    ];
    $suggestions = [['name' => 'Pleated blinds', 'url' => '#main'], ['name' => 'Blackout', 'url' => '#main'], ['name' => 'Fabric samples', 'url' => '#main']];
    $customTrust = [['icon' => 'truck', 'label' => 'Delivery in 5 days', 'text' => null], ['icon' => 'phone', 'label' => 'Call us', 'text' => 'Weekdays 09:00 to 18:00']];
@endphp

<div class="flex flex-col gap-12" data-styleguide-commerce>
    <section class="flex flex-col gap-6" aria-labelledby="sg-free-shipping">
        <h3 id="sg-free-shipping" class="heading-card">Free shipping progress</h3>
        <p class="text-sm text-gray-700">Bar toward the free-shipping threshold: empty, in progress, almost there, achieved, no threshold.</p>
        <div class="specimens max-w-xl">
            <x-store.free-shipping-progress :threshold-minor="500000" :current-minor="0" :currency="$currency" />
            <x-store.free-shipping-progress :threshold-minor="500000" :current-minor="245000" :currency="$currency" />
            <x-store.free-shipping-progress :threshold-minor="500000" :current-minor="499000" :currency="$currency" />
            <x-store.free-shipping-progress :threshold-minor="500000" :current-minor="650000" :currency="$currency" />
            <x-store.free-shipping-progress :threshold-minor="0" :current-minor="0" :currency="$currency" />
        </div>
    </section>

    <section class="flex flex-col gap-6" aria-labelledby="sg-timeline">
        <h3 id="sg-timeline" class="heading-card">Order timeline</h3>
        <p class="text-sm text-gray-700">Complete, current, upcoming and failed steps; with carrier and tracking link; without them; empty.</p>
        <div class="specimens max-w-xl">
            <x-store.order-timeline :steps="$timelineSteps" carrier="Example Cargo" tracking-number="TRK-000123" tracking-url="https://example.com/track" />
            <x-store.order-timeline :steps="$failedSteps" />
            <x-store.order-timeline :steps="[]" />
        </div>
    </section>

    <section class="flex flex-col gap-6" aria-labelledby="sg-size-guide">
        <h3 id="sg-size-guide" class="heading-card">Size guide</h3>
        <p class="text-sm text-gray-700">Opens a dialog: width and height drawings, inside and outside mount, limits table. Second one has no limits.</p>
        <div class="specimens">
            <x-store.size-guide name="size-guide-demo" :limits="$limits" />
            <x-store.size-guide name="size-guide-plain" />
        </div>
    </section>

    <section class="flex flex-col gap-6" aria-labelledby="sg-gift-note">
        <h3 id="sg-gift-note" class="heading-card">Gift note</h3>
        <p class="text-sm text-gray-700">Closed, open with text, and open with an error.</p>
        <div class="specimens max-w-xl">
            <x-store.gift-note name="gift_note_closed" />
            <x-store.gift-note name="gift_note_open" :enabled="true" value="Happy new home!" :max="120" />
            <x-store.gift-note name="gift_note_error" :enabled="true" value="" error="The note is too long." />
        </div>
    </section>

    <section class="flex flex-col gap-6" aria-labelledby="sg-quick-view">
        <h3 id="sg-quick-view" class="heading-card">Quick view</h3>
        <p class="text-sm text-gray-700">Dialog with a picture, with discount and options; and one without picture, price or options.</p>
        <div class="specimens">
            <x-store.quick-view name="quick-view-full" product-name="White Pleated Blind" url="#main" :price="$price" :compare-at="$compareAt" :image="$sampleImage" :options="$quickOptions">
                <x-store.button>Add to cart</x-store.button>
            </x-store.quick-view>
            <x-store.quick-view name="quick-view-bare" product-name="Cream Pleated Blind with a Very Long Product Name that Wraps" url="#main" />
            <x-store.quick-view-button product="01HZZZZZZZZZZZZZZZZZZZZZZZ" name="White Pleated Blind" />
        </div>
        <div class="specimens max-w-3xl">
            <x-store.quick-view-body heading="White Pleated Blind" product-name="White Pleated Blind" url="#main" :price="$price" :notes="['Production time: 5 working days']" summary="Shown inside the panel a listing fills on demand." />
        </div>
    </section>

    <section class="flex flex-col gap-6" aria-labelledby="sg-compare">
        <h3 id="sg-compare" class="heading-card">Compare</h3>
        <p class="text-sm text-gray-700">Toggles (the list holds up to four and is kept in this browser), the sticky bar and the table with a sticky first column.</p>
        <div class="specimens">
            <ul class="flex flex-wrap gap-4">
                @foreach ($compareProducts as $product)
                    <li><x-store.compare-toggle :id="$product['id']" :name="$product['name']" :url="$product['url']" /></li>
                @endforeach
            </ul>
            <x-store.compare-bar url="#main" class="static!" />
            <x-store.compare-table :products="array_slice($compareProducts, 0, 3)" :rows="$compareRows" />
            <x-store.compare-table :products="array_slice($compareProducts, 0, 1)" :rows="[]" />
        </div>
    </section>

    <section class="flex flex-col gap-6" aria-labelledby="sg-delivery">
        <h3 id="sg-delivery" class="heading-card">Delivery estimate</h3>
        <p class="text-sm text-gray-700">Estimated (with production time), single day, delayed, unknown.</p>
        <div class="specimens max-w-xl">
            <x-store.delivery-estimate :min-days="2" :max-days="4" :production-days="7" />
            <x-store.delivery-estimate :min-days="1" :max-days="1" />
            <x-store.delivery-estimate :min-days="2" :max-days="4" :production-days="7" :delay-days="3" />
            <x-store.delivery-estimate />
        </div>
    </section>

    <section class="flex flex-col gap-6" aria-labelledby="sg-trust">
        <h3 id="sg-trust" class="heading-card">Trust badges</h3>
        <p class="text-sm text-gray-700">Default four, as a two-column grid, and a custom list.</p>
        <div class="specimens">
            <x-store.trust-badges />
            <x-store.trust-badges layout="grid" class="max-w-xl" />
            <x-store.trust-badges :items="$customTrust" class="max-w-xl" />
        </div>
    </section>

    <section class="flex flex-col gap-6" aria-labelledby="sg-empty-results">
        <h3 id="sg-empty-results" class="heading-card">Empty results</h3>
        <p class="text-sm text-gray-700">With the search words, suggestions and a way back; and the plain filter version.</p>
        <div class="specimens">
            <x-store.empty-results query="pleated blnd" :suggestions="$suggestions" reset-url="#main" />
            <x-store.empty-results />
        </div>
    </section>

    <section class="flex flex-col gap-6" aria-labelledby="sg-coupon">
        <h3 id="sg-coupon" class="heading-card">Coupon field</h3>
        <p class="text-sm text-gray-700">Idle, applying, applied, invalid (default message and a custom one).</p>
        <div class="specimens">
            <x-store.coupon-field name="coupon_idle" />
            <x-store.coupon-field name="coupon_applying" state="applying" code="WINTER10" />
            <x-store.coupon-field name="coupon_applied" state="applied" code="WINTER10" />
            <x-store.coupon-field name="coupon_invalid" state="invalid" code="WRONG" />
            <x-store.coupon-field name="coupon_custom" state="invalid" code="SMALL" error="The basket is below the minimum for this code." />
        </div>
    </section>
</div>
