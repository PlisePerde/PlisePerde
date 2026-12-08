@php
    $summaryRows = [['label' => 'Subtotal', 'value' => 'TRY2,400.00'], ['label' => 'Discount', 'value' => '-TRY100.00', 'tone' => 'success']];
    $orderRows = [['label' => 'Shipping', 'value' => 'TRY0.00', 'tone' => 'muted']];
    $sgDsRows = [['label' => 'Shipping', 'value' => 'Free', 'tone' => 'muted'], ['label' => 'Total', 'value' => 'TRY2,300.00', 'total' => true]];
@endphp

<section aria-label="Shared building blocks" class="specimens">
    <x-store.section-heading number="D2" eyebrow="Design system 2.0" title="Shared building blocks" />

    <x-store.title-block :level="3" role="card" eyebrow="Eyebrow" title="Title block" description="Eyebrow, heading and description with one spacing.">
        <x-slot:actions>
            <x-store.button variant="secondary" size="sm">Action</x-store.button>
        </x-slot:actions>
    </x-store.title-block>

    <div class="flex min-w-0 flex-col gap-group">
        <x-store.title-block :level="3" role="display" title="Display role" />
        <x-store.title-block :level="3" role="page" title="Page role" description="With a description." />
        <x-store.title-block :level="3" role="section" align="center" eyebrow="Centred" title="Section role" />
    </div>

    <div class="flex flex-wrap gap-action">
        <x-store.chip href="#main" :selected="true">Selected link</x-store.chip>
        <x-store.chip>Toggle</x-store.chip>
        <x-store.chip :removable="true" remove-label="Remove filter White">White</x-store.chip>
        <x-store.chip :disabled="true">Disabled</x-store.chip>
    </div>

    <x-store.prose>
        <p>Reading text keeps one column and one rhythm.</p>
        <p>A second paragraph shows the space between paragraphs.</p>
    </x-store.prose>

    <x-store.cart-line variant="compact" name="Pleated blind, white" :picture="config('store.theme_color')" :meta="['120 x 160 cm']" unit-price="TRY1,200.00" total="TRY2,400.00">
        <x-slot:actions>
            <x-store.button variant="ghost" size="sm">Remove</x-store.button>
        </x-slot:actions>
    </x-store.cart-line>

    <div class="flex min-w-0 max-w-xl flex-col gap-group">
        <x-store.cart-line name="Default line" href="#main" :picture="config('store.theme_color')" :meta="['120 x 160 cm']" :choices="['White', 'Left side']" unit-price="TRY1,200.00" total="TRY2,400.00" :issues="['This size is no longer made.']">
            <x-slot:notice><p>The price changed since you added it.</p></x-slot:notice>
            <x-slot:quantity><x-store.quantity :quantity="2" :compact="true" item-name="Default line" /></x-slot:quantity>
        </x-store.cart-line>
        <x-store.cart-line variant="summary" name="Summary line" :meta="['100 x 120 cm']" total="TRY900.00" />
    </div>

    <x-store.summary-list :rows="$summaryRows" />

    <x-store.summary-list :rows="$sgDsRows" />

    <x-store.order-summary title="Open summary" :rows="$orderRows" total="TRY2,300.00" />

    <x-store.order-summary title="Order summary" :rows="$orderRows" total="TRY2,300.00" :collapsible="true" x-data="summaryFold" data-sg-fold />

    <x-store.stock-alert-form id="sg-stock-alert" action="requestStockAlert" model="stockAlertEmail" hint="One e-mail when the product returns." />

    <x-store.stock-alert-form id="sg-stock-alert-sent" action="requestStockAlert" model="stockAlertSent" :sent="true" />

    {{-- hideAtLg stays on, so the fixed bar only appears in a phone-wide window. --}}
    <x-store.bottom-bar label="Example action bar" class="static!">
        <span class="type-price-lg">TRY2,450.00</span>
        <x-slot:actions>
            <x-store.button size="lg">Add to cart</x-store.button>
        </x-slot:actions>
    </x-store.bottom-bar>
</section>
