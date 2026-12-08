<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Styleguide</title>
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="{{ config('store.theme_color') }}">
    @vite(['resources/css/app.css', 'resources/css/styleguide.css', 'resources/js/app.js'])
    @livewireStyles(['nonce' => Vite::cspNonce()])
</head>
<body class="bg-white text-text-strong" data-error-session-expired="{{ __('errors.419.title') }}" data-error-server="{{ __('errors.500.title') }}">
    <x-store.header :menu="[['label' => 'Home', 'url' => '#main', 'active' => true], ['label' => 'Sale', 'url' => '#main', 'danger' => true]]" :cart-count="2" />
    <main id="main" lang="{{ $sampleLanguage }}" class="container-page section-space flex flex-col gap-16">
        <h1 class="type-page-title">Styleguide</h1>

        @include('store.styleguide.catalog.index')

        @php
            $guideTabs = ['tokens' => 'Tokens', 'foundations' => 'Foundations', 'buttons' => 'Buttons', 'forms' => 'Forms', 'feedback' => 'Feedback', 'data' => 'Data', 'catalog' => 'Catalog', 'navigation' => 'Navigation', 'content' => 'Content', 'pages' => 'Pages', 'documents' => 'Mail and PDF', 'controls' => 'Controls', 'overlays' => 'Overlays', 'commerce' => 'Commerce', 'guidelines' => 'Guidelines', 'media' => 'Media', 'fields' => 'Fields', 'layout' => 'Layout', 'shopping' => 'Shopping', 'corporate' => 'Corporate', 'states' => 'States', 'blocks' => 'Blocks', 'long' => __('ds2_catalog.tab_long')];
        @endphp
        <x-store.tabs :tabs="$guideTabs" aria-label="Styleguide groups" x-on:sg-open.window="active = $event.detail">
        <x-store.tab-panel id="tokens" class="specimen-groups">
@include('store.styleguide.tokens')
        </x-store.tab-panel>
        <x-store.tab-panel id="foundations" class="specimen-groups">
@include('store.styleguide.foundations')
        </x-store.tab-panel>
        <x-store.tab-panel id="buttons" class="specimen-groups">
@include('store.styleguide.buttons')
        <section aria-labelledby="sg-buttons" class="specimens">
            <x-store.section-heading number="01" eyebrow="Form" title="Buttons" />
            <div class="flex flex-wrap gap-3">
                <x-store.button variant="primary">Primary</x-store.button>
                <x-store.button variant="secondary">Secondary</x-store.button>
                <x-store.button variant="dark">Dark</x-store.button>
                <x-store.button variant="ghost">Ghost</x-store.button>
                <x-store.button variant="danger">Danger</x-store.button>
                <x-store.button variant="primary" aria-disabled="true">Disabled</x-store.button>
                <x-store.button variant="secondary" href="#main">Link <x-store.icon name="arrow-right" size="size-4" /></x-store.button>
            </div>
        </section>
        </x-store.tab-panel>
        <x-store.tab-panel id="forms" class="specimen-groups">
        <section class="specimens">
            <x-store.section-heading number="02" eyebrow="Form" title="Fields" />
            <div class="grid max-w-xl gap-6">
                <x-store.field name="sg-name" label="Name" hint="Hint text"><x-store.input name="sg-name" hint="Hint text" /></x-store.field>
                <x-store.field name="sg-error" label="Email" error="Invalid value" required><x-store.input name="sg-error" type="email" error="Invalid value" /></x-store.field>
                <x-store.field name="sg-select" label="Select"><x-store.select name="sg-select" :options="['a' => 'Option A', 'b' => 'Option B']" selected="a" /></x-store.field>
                <x-store.field name="phone" label="Phone"><x-store.phone-input :countries="array_combine(['TR', 'DE'], ['Türkiye (+90)', 'Germany (+49)'])" country="TR" hint="Hint text" /></x-store.field>
                <div>
                    <x-store.honeypot model="website" />
                    <x-store.turnstile />
                    <x-store.checkbox name="sg-check" value="1" label="Checkbox" count="12" />
                    <x-store.radio name="sg-radio" value="1" label="Radio" />
                </div>
            </div>
        </section>
@include('store.styleguide.forms')
        </x-store.tab-panel>
        <x-store.tab-panel id="feedback" class="specimen-groups">
@include('store.styleguide.feedback')
        <section class="specimens">
            <x-store.section-heading number="07" eyebrow="Katman" title="Overlays and states" />
            <div class="flex flex-wrap gap-3">
                <x-store.button variant="secondary" x-data x-on:click="$dispatch('open-sg-modal')">Modal</x-store.button>
                <x-store.button variant="secondary" x-data x-on:click="$dispatch('open-sg-sheet')">Bottom sheet</x-store.button>
                <x-store.button variant="secondary" x-data x-on:click="$dispatch('open-sg-drawer')">Drawer</x-store.button>
                <x-store.button variant="secondary" x-data x-on:click="$dispatch('open-sg-categories')">Category sheet</x-store.button>
                <x-store.button variant="secondary" x-data x-on:click="$dispatch('toast', { message: 'Saved' })">Toast</x-store.button>
            </div>
            <x-store.empty-state title="Empty" description="Nothing here yet." />
            <x-store.campaign-area :level="3" :campaign="['eyebrow' => 'CAMPAIGN EYEBROW', 'title' => 'Campaign area', 'body' => 'Two columns with corner marks.', 'buttons' => [['label' => 'Primary', 'url' => '#main', 'external' => false]], 'image' => null, 'image_alt' => '']" />
            <x-store.instagram-grid :items="[]" />
            <x-store.empty-cart-actions />
            <x-store.contact-actions />
            <x-store.shop-location heading="Showroom" />
            <div class="grid grid-cols-1 gap-3 md:grid-cols-4">
                <x-store.skeleton variant="product-card" />
                <x-store.skeleton variant="card" />
                <x-store.skeleton variant="media" />
                <x-store.skeleton />
            </div>
            <div class="relative size-48 max-w-full border border-border p-4">
                <x-store.corner-marks />
                <span class="mono-label">Corner marks</span>
            </div>
        </section>
        </x-store.tab-panel>
        <x-store.tab-panel id="data" class="specimen-groups">
@include('store.styleguide.data')
        <section class="specimens">
            <x-store.section-heading number="08" eyebrow="Liste" title="Filters, pagination, gallery" />
            <x-store.filter-group label="Color" :collapsible="true"><x-store.checkbox name="sg-color" value="white" label="White" count="4" /></x-store.filter-group>
            <x-store.filter-group label="Mechanism"><x-store.radio name="sg-mech" value="chain" label="Chain" /></x-store.filter-group>
            <x-store.pagination :paginator="$paginator" />
            <x-store.offer-list placement="styleguide" :offers="[['id' => 1, 'title' => 'Mounting set', 'body' => 'Fits your blind', 'url' => '#', 'discount' => '10']]" />
            <x-store.gallery :images="$images" product-name="Product A" class="max-w-md" />
            <x-store.dimension-input name="sg-width" label="Width" :min="40" :max="300" />
            <x-store.checkout-stage :number="1" title="Checkout stage" :open="true"><p>Stage fields</p></x-store.checkout-stage>
            <div x-data="wizardSteps('adim')">
                <x-store.wizard-step :index="0" key="sg-size" title="Size" summary="120 × 180 cm"><p>Size fields</p></x-store.wizard-step>
                <x-store.wizard-step :index="1" key="sg-fabric" title="Fabric"><p>Fabric choices</p></x-store.wizard-step>
                <x-store.wizard-step :index="2" key="sg-summary" title="Summary" :last="true"><p>Summary</p></x-store.wizard-step>
            </div>
            <x-store.announcement-bar left="Free shipping" phone="0 212 000 00 00" phone-e164="+902120000000" />
            <x-store.topbar />
            <x-store.app-bar title="Product A" back-url="#main" />
            <x-store.sticky-cta :price="'TRY2,450.00'" label="Add to cart" />
            <x-store.region-selector />
            <livewire:store.newsletter-form />
            <x-store.button variant="secondary" x-data x-on:click="$dispatch('open-install-prompt')">Install prompt</x-store.button>
            <x-store.button variant="secondary" x-data x-on:click="$dispatch('open-update-prompt')">Update prompt</x-store.button>
        </section>
        </x-store.tab-panel>
        <x-store.tab-panel id="catalog" class="specimen-groups">
        <section class="specimens">
            <x-store.section-heading number="03" eyebrow="Katalog" title="Badges and price" />
            <div class="flex flex-wrap gap-3">
                <x-store.badge variant="new">New</x-store.badge>
                <x-store.badge variant="sale">-%20</x-store.badge>
                <x-store.badge variant="cart-discount">Cart discount</x-store.badge>
                <x-store.badge variant="made-to-measure">Made to measure</x-store.badge>
            </div>
            <x-store.price :amount="$price" size="lg" />
            <x-store.price :amount="$priceWithFraction" :compare-at="$compareAt" />
            <x-store.production-line :days="5" estimated-date="02.12" />
            <x-store.stock-line :in-stock="true" />
            <x-store.stock-line :in-stock="false" />
            <p class="text-lg font-semibold"><x-store.brand-mark /></p>
            <x-store.language-links :links="[['code' => 'tr', 'tag' => 'tr', 'name' => 'Türkçe', 'url' => '#main', 'current' => true], ['code' => 'en', 'tag' => 'en-US', 'name' => 'English', 'url' => '#main', 'current' => false]]" />
            <x-store.locale-menu />
            <x-store.option-pill :disabled="true" reason="Not available with this fabric">Motorised</x-store.option-pill>
        </section>
        <section class="specimens">
            <x-store.section-heading number="04" eyebrow="Katalog" title="Cards" />
            <x-store.grid>
                <li><x-store.product-card name="Product A" url="#main" :price="$price" :compare-at="$compareAt" :from-price="true" badge="New" /></li>
                <li><x-store.product-card name="Product B" url="#main" :price="$priceWithFraction" /></li>
                <li><x-store.category-card name="Category A" url="#main" number="01" /></li>
            </x-store.grid>
        </section>
        <section class="specimens">
            <x-store.section-heading number="05" eyebrow="Seçim" title="Options" />
            <div class="flex flex-wrap items-center gap-3">
                <x-store.option-pill :selected="true">Zincirli</x-store.option-pill>
                <x-store.option-pill>Motorlu</x-store.option-pill>
                <x-store.option-pill :disabled="true">Pilli</x-store.option-pill>
                <x-store.swatch label="White" :color="$swatchWhite" :selected="true" />
                <x-store.swatch label="Grey" :color="$swatchGrey" />
                <x-store.swatch label="White, +5%" :color="$swatchWhite"><span class="tabular-nums text-xs text-text-body" aria-hidden="true">+%5</span></x-store.swatch>
                <x-store.quantity />
                <x-store.filter-chip label="White" />
            </div>
            <x-store.cart-removed name="Product A" />
            <x-store.product-limits text="A narrow light gap stays at the sides." />
            <x-store.product-media name="Sample product" />
            <x-store.certificates :certificates="[['name' => 'Sample certificate', 'url' => '#main']]" />
            <x-store.keep-configuration name="Sample size" />
            <x-store.saved-configurations />
            <x-store.blind-preview :width-mm="1200" :height-mm="1600" />
            <x-store.measure-guarantee :offer="['days' => 30, 'maxUnits' => 5, 'terms' => 'Sample terms']" />
            <x-store.measure-responsibility />
            <x-store.social-icon network="instagram" />
            @php($warrantyRows = [['component' => \App\Enums\WarrantyComponent::cases()[0], 'months' => 24]])
            <x-store.product-warranty :rows="$warrantyRows" />
            <x-store.sample-dispatch />
            <x-store.guarantee-notice :notice="['image' => $sampleImage, 'alt' => 'Sample notice']" />
            <x-store.withdrawal-statement :lines="[]" :step="2" :pieces="[]" number="SP-0001" email="name@example.test" />
            <x-store.facet-values facet="features" :values="[['value' => 'room-kitchen', 'label' => 'Kitchen', 'hex' => null, 'selected' => false, 'count' => 3, 'disabled' => false]]" />
            <x-store.video-block :block="['title' => 'How to measure', 'url' => 'https://example.test/video']" />
            <x-store.download-block :block="['title' => 'Measuring sheet', 'file' => 'content/sheet.pdf']" />
            <x-store.subcategory-tiles :categories="[['name' => 'Category B', 'url' => '#main', 'image' => null]]" />
            <x-store.payment-marks :marks="[['image' => $sampleImage, 'alt' => 'Sample mark']]" />
            <div class="relative h-40" x-data="{ open: false }"><x-store.mega-panel :item="['label' => 'Rooms', 'url' => '#main', 'picture' => null, 'children' => [['label' => 'Kitchen', 'url' => '#main']]]" /></div>
            <x-store.header-flyout name="sample" label="Account" width="narrow" class="justify-end">
                <x-slot:trigger>
                    <x-store.icon-button icon="user" label="Account" data-flyout-trigger aria-controls="header-flyout-sample" aria-expanded="false" x-bind:aria-expanded="shown" />
                </x-slot:trigger>
                <x-store.account-links />
            </x-store.header-flyout>
            <x-store.fabric-table :columns="['fabric' => 'Fabric', 'light' => 'Light']" :rows="[['fabric' => 'White sheer', 'light' => 'Sheer']]" />
            <x-store.measure-help :help="['id' => 0, 'name' => 'Clamp fit', 'text' => 'Measure the glass from bead to bead.', 'drawing' => null, 'clearance' => 'Depth of the glazing bead?', 'minimum' => 12, 'short' => false]" />
            <x-store.fabric-facts :option="new \App\Models\Option(['value_key' => 'sample', 'is_wet_area_suitable' => true])" locale="en" />
            <x-store.zoomable :picture="$sampleImage" alt="Sample" class="w-24" />
            <div class="flex items-start gap-4">
                <x-store.line-picture :colour="$swatchWhite" />
                <x-store.line-choices :choices="['Fabric: White sheer', 'Mechanism: Chain']" />
            </div>
            <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                <x-store.option-card name="White sheer" description="Softens the daylight." :colour="$swatchWhite" :selected="true" />
                <x-store.option-card name="Grey dim-out" effect="+%5" :colour="$swatchGrey" />
                <x-store.option-card name="Anthracite" :sold-out="true" :disabled="true" />
            </div>
            <x-store.spec-table :rows="['Light transmission' => 'Semi', 'Mechanism' => 'Chain']" />
            <x-store.breadcrumb :items="[['label' => 'Home', 'url' => '#main'], ['label' => 'Category', 'url' => '#main'], ['label' => 'Product']]" />
        </section>
        </x-store.tab-panel>
        <x-store.tab-panel id="navigation" class="specimen-groups">
        <section class="specimens">
            <x-store.section-heading number="04" eyebrow="Arama" title="Search filters and help" />
            <x-store.search-filters :filters="['categories' => ['category-a' => 'Category A'], 'colours' => ['white' => 'White'], 'category' => '', 'state' => new \App\Services\Catalog\Listing\ListingState(), 'active' => false]" category-param="category" query="blind" />
            <x-store.search-help :help="['popular' => [['name' => 'blind', 'url' => '#main']], 'products' => [], 'whatsapp' => '#main', 'phone' => ['label' => 'Phone', 'url' => '#main'], 'email' => null]" />
            <x-store.store-rating />
            <x-store.store-review-card :review="['rating' => 5, 'author' => 'A. B.', 'date' => '2026-01-01', 'locale' => 'en', 'body' => 'Sample review text.']" />
        </section>
        <section class="specimens">
            <x-store.section-heading number="06" eyebrow="Gezinme" title="Tabs" />
            <x-store.tabs :tabs="['desc' => 'Description', 'spec' => 'Specs']">
                <x-store.tab-panel id="desc"><p>Description panel</p></x-store.tab-panel>
                <x-store.tab-panel id="spec"><p>Specs panel</p></x-store.tab-panel>
            </x-store.tabs>
            <x-store.link href="/" class="text-primary-600 hover:text-primary-700">Home</x-store.link>
        </section>
        </x-store.tab-panel>
        <x-store.tab-panel id="content" class="specimen-groups">
        <x-store.page-header type="category" :level="3" title="Category title" description="A long description of the category that explains the products, materials and measures in detail so that the clamped text and the read more button can be reviewed." :breadcrumbs="[['label' => 'Home', 'url' => '/'], ['label' => 'Category']]" meta="24 products" />
        <x-store.discount-rows :rows="[['title' => 'Campaign', 'amount' => 'TRY100.00'], ['title' => 'Free shipping', 'amount' => null]]" />
        <x-store.unserved-country-contact :channels="[['url' => '#main', 'label' => 'info@example.test']]" />
        <x-store.edited-notice />
        <x-store.product-safety />
        <x-store.privacy-notice />
        <x-store.cookie-register />
        <x-store.faq :items="[['question' => 'Question?', 'answer' => 'Answer text.']]" />
        <section class="specimens">
            <x-store.content-blocks :blocks="[['type' => 'heading', 'level' => 2, 'text' => 'Content block'], ['type' => 'paragraph', 'text' => 'Paragraph text.']]" />
            <x-store.responsive-image :image="$sampleImage" alt="Product A" sizes="96px" class="size-24 border border-border" />
            <x-store.image-text :block="['title' => 'Image and text', 'text' => 'Text beside a picture.', 'side' => 'left', 'image' => $sampleImage, 'alt' => 'Product A']" />
            <x-store.contact-card :card="['brand' => 'Brand', 'phone' => '0 212 000 00 00', 'phone_e164' => '+902120000000', 'email' => 'info@example.test', 'address' => 'Street 1']" />
            <x-store.blog-tools action="#main" name="q" :topics="[['label' => 'Guides', 'url' => '#main', 'current' => false]]" />
            <x-store.post-list :items="[['title' => 'Post title', 'excerpt' => 'Excerpt', 'url' => '#main', 'date' => null, 'minutes' => 3]]" />
        </section>
        </x-store.tab-panel>
        <x-store.tab-panel id="pages" class="specimen-groups">
@include('store.styleguide.pages')
        </x-store.tab-panel>
        <x-store.tab-panel id="documents" class="specimen-groups">
@include('store.styleguide.documents')
        </x-store.tab-panel>
                <x-store.tab-panel id="controls" class="specimen-groups">
@include('store.styleguide.controls')
        </x-store.tab-panel>
        <x-store.tab-panel id="overlays" class="specimen-groups">
@include('store.styleguide.overlays')
        </x-store.tab-panel>
        <x-store.tab-panel id="commerce" class="specimen-groups">
@include('store.styleguide.commerce')
        </x-store.tab-panel>
        <x-store.tab-panel id="guidelines" class="specimen-groups">
@include('store.styleguide.guidelines')
        </x-store.tab-panel>
        <x-store.tab-panel id="media" class="specimen-groups">
@include('store.styleguide.media')
        </x-store.tab-panel>
        <x-store.tab-panel id="fields" class="specimen-groups">
@include('store.styleguide.fields')
        </x-store.tab-panel>
        <x-store.tab-panel id="layout" class="specimen-groups">
@include('store.styleguide.layout')
        </x-store.tab-panel>
        <x-store.tab-panel id="shopping" class="specimen-groups">
@include('store.styleguide.shopping')
        </x-store.tab-panel>
        <x-store.tab-panel id="corporate" class="specimen-groups">
@include('store.styleguide.corporate')
        </x-store.tab-panel>
        <x-store.tab-panel id="states" class="specimen-groups">
@include('store.styleguide.states')
        </x-store.tab-panel>
        <x-store.tab-panel id="blocks" class="specimen-groups">
@include('store.styleguide.ds2')
        </x-store.tab-panel>
        <x-store.tab-panel id="long" class="specimen-groups">
@include('store.styleguide.long')
        </x-store.tab-panel>
</x-store.tabs>
    </main>
    <x-store.footer :columns="[['title' => 'Shop', 'links' => [['label' => 'All', 'url' => '#main']]]]" :legal-links="[['label' => 'Privacy', 'url' => '#main']]" />
    <x-store.tab-bar :items="$tabs" />
    <x-store.install-prompt />
    <x-store.update-prompt />

    <x-store.modal name="sg-modal" title="Modal"><p>Modal content</p></x-store.modal>
    <x-store.bottom-sheet name="sg-sheet" title="Bottom sheet"><p>Sheet content</p></x-store.bottom-sheet>
    <x-store.drawer name="sg-drawer" title="Drawer"><p>Drawer content</p></x-store.drawer>
    <x-store.category-sheet name="sg-categories" :categories="[['label' => 'Category A', 'name' => 'Category A', 'url' => '#main', 'active' => true]]" />
    <x-store.shell-menu :menu="[['label' => 'Home', 'url' => '#main', 'active' => true]]" />
    <x-store.toast />
    <x-store.locale-suggestion />
    <x-store.language-switcher />
    <x-store.analytics-event :event="null" />
    @livewireScripts(['nonce' => Vite::cspNonce()])
</body>
</html>
