@php
    $longItems = [['label' => $long['title'], 'url' => '#main'], ['label' => $long['code'], 'url' => '#main']];
    $sgContentBreadcrumbs = [['label' => $long['word'], 'url' => '/'], ['label' => $long['title']]];
    $sgContentItems = [['label' => $long['word'], 'url' => '#main'], ['label' => $long['title'], 'url' => '#main'], ['label' => $long['code']]];
    $sgContentItems2 = [['id' => 'a', 'title' => $long['title'].' '.$long['code'], 'body' => $long['text'].' '.$long['code'], 'open' => true]];
    $sgContentItems3 = [['question' => $long['title'], 'answer' => $long['text'].' '.$long['code']]];
    $sgContentHeadings = [['id' => 'sg-l-toc', 'label' => $long['word'], 'level' => 2], ['id' => 'sg-l-toc', 'label' => $long['code'], 'level' => 3]];
    $sgContentBlocks = [['type' => 'heading', 'level' => 3, 'text' => $long['word']], ['type' => 'paragraph', 'text' => $long['text'].' '.$long['code']]];
    $sgContentBlock = ['title' => $long['word'], 'text' => $long['text'].' '.$long['code'], 'side' => 'left', 'image' => $sampleImage, 'alt' => $long['title']];
    $sgContentCard = ['brand' => $long['word'], 'phone' => '+49 000 000 000 000', 'phone_e164' => '+49000000000000', 'email' => $long['email'], 'address' => $long['title']];
    $sgContentHours = [$long['title'] => '09:00 - 18:00'];
    $sgContentBlock2 = ['title' => $long['title'].' '.$long['code'], 'description' => $long['text'], 'file' => 'content/sheet.pdf'];
    $sgContentBlock3 = ['title' => $long['title'], 'url' => 'https://example.test/video', 'description' => $long['text'].' '.$long['code']];
    $sgContentNotes = [['text' => $long['text'].' '.$long['code']]];
    $sgContentSlides = [['url' => '/favicon.ico', 'thumb' => '/favicon.ico', 'alt' => $long['title'], 'caption' => $long['text'].' '.$long['code'], 'width' => 96, 'height' => 96]];
    $sgContentImages = [['url' => '/favicon.ico', 'thumb' => '/favicon.ico', 'alt' => $long['title'], 'caption' => $long['text'], 'width' => 96, 'height' => 96]];
    $sgContentColumns = ['name' => $long['word'], 'price' => $long['label']];
    $sgContentRows = [['name' => $long['code'], 'price' => $amount]];
    $sgContentRows2 = [['term' => $long['word'], 'description' => $long['text'].' '.$long['code']]];
    $sgContentItems4 = [['id' => 'sg-l-tree', 'label' => $long['word'], 'children' => [['id' => 'sg-l-leaf', 'label' => $long['code']]]]];
    $sgContentTabs = ['sg-l-tab-a' => $long['title'], 'sg-l-tab-b' => $long['word']];
    $sgContentTabs2 = ['sg-l-fold' => $long['title']];
    $sgContentPeople = array_fill(0, 12, ['name' => $long['name']]);
    $sgContentItems5 = [['title' => $long['title'], 'excerpt' => $long['text'].' '.$long['code'], 'url' => '#main', 'date' => null, 'minutes' => 1234567]];
    $sgContentTopics = [['label' => $long['word'], 'url' => '#main', 'current' => true]];
    $sgContentSections = ['pages' => $longItems, 'categories' => [], 'products' => [], 'blog' => [], 'legal' => []];
    $sgContentLinks = [['code' => 'de', 'tag' => 'de-DE', 'name' => $long['word'], 'url' => '#main', 'current' => true], ['code' => 'nl', 'tag' => 'nl-NL', 'name' => $long['label'], 'url' => '#main', 'current' => false]];
@endphp
<div class="sg-long" data-specimen="long" data-specimen-of="title-block" id="sg-l-title-block" lang="{{ $german }}">
    <x-store.title-block :level="3" :eyebrow="$long['label']" :title="$long['title'].' '.$long['code']" :description="$long['text']">
        <p>{{ $long['word'] }}</p>
        <x-slot:actions><x-store.button variant="secondary" size="sm">{{ $long['title'] }}</x-store.button></x-slot:actions>
    </x-store.title-block>
    <x-store.title-block :level="4" role="card" align="center" :title="$long['word']" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="section-heading" id="sg-l-section-heading" lang="{{ $german }}">
    <x-store.section-heading :level="3" number="1234567" :eyebrow="$long['label']" :title="$long['word']" :description="$long['text']" link="#main" :link-label="$long['title']" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="page-header" id="sg-l-page-header" lang="{{ $german }}">
    <x-store.page-header type="category" :level="3" :title="$long['title']" :description="$long['text'].' '.$long['code']" :breadcrumbs="$sgContentBreadcrumbs" :meta="$amount" :chips="[$long['label']]" :schema="false" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="breadcrumb" id="sg-l-breadcrumb" lang="{{ $german }}">
    <x-store.breadcrumb :items="$sgContentItems" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="section" id="sg-l-section" lang="{{ $german }}">
    <x-store.section :level="3" width="full" :title="$long['title']" :description="$long['text']">{{ $long['code'] }}</x-store.section>
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="columns" id="sg-l-columns" lang="{{ $german }}">
    <x-store.columns :count="3"><p class="type-body">{{ $long['word'] }}</p><p class="type-body">{{ $long['code'] }}</p><p class="type-body">{{ $long['title'] }}</p></x-store.columns>
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="grid" id="sg-l-grid" lang="{{ $german }}">
    <x-store.grid><li><x-store.product-card :name="$long['word']" url="#main" :price="$big" /></li><li><x-store.product-card :name="$long['code']" url="#main" :price="$big" /></li></x-store.grid>
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="card" id="sg-l-card" lang="{{ $german }}">
    <x-store.card :title="$long['title']" :eyebrow="$long['word']" :meta="[$long['code'], $amount]" href="#main">
        {{ $long['text'] }}
        <x-slot:footer><x-store.button size="sm">{{ $long['title'] }}</x-store.button></x-slot:footer>
    </x-store.card>
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="card-group" id="sg-l-card-group" lang="{{ $german }}">
    <x-store.card-group :columns="2"><x-store.card :title="$long['word']" /><x-store.card :title="$long['code']" /></x-store.card-group>
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="accordion" id="sg-l-accordion" lang="{{ $german }}">
    <x-store.accordion id="sg-l-acc" :items="$sgContentItems2" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="faq" id="sg-l-faq" lang="{{ $german }}">
    <x-store.faq :items="$sgContentItems3" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="info-panel" id="sg-l-info-panel" lang="{{ $german }}">
    <x-store.info-panel :title="$long['word']" :collapsible="true">{{ $long['text'] }} {{ $long['code'] }}<x-slot:actions><x-store.button size="sm" variant="secondary">{{ $long['title'] }}</x-store.button></x-slot:actions></x-store.info-panel>
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="toc" id="sg-l-toc" lang="{{ $german }}">
    <x-store.toc target="#sg-l-toc" :title="$long['title']" :headings="$sgContentHeadings" class="static!" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="prose" id="sg-l-prose" lang="{{ $german }}">
    <x-store.prose><h3>{{ $long['word'] }}</h3><p>{{ $long['text'] }} {{ $long['code'] }}</p><ul><li>{{ $long['title'] }}</li></ul></x-store.prose>
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="content-blocks" id="sg-l-content-blocks" lang="{{ $german }}">
    <x-store.content-blocks :blocks="$sgContentBlocks" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="image-text" id="sg-l-image-text" lang="{{ $german }}">
    <x-store.image-text :block="$sgContentBlock" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="contact-card" id="sg-l-contact-card" lang="{{ $german }}">
    <x-store.contact-card :card="$sgContentCard" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="contact-actions" id="sg-l-contact-actions">
    <x-store.contact-actions />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="shop-location" id="sg-l-shop-location" lang="{{ $german }}">
    <x-store.shop-location :heading="$long['title']"><p class="type-body">{{ $long['text'] }}</p></x-store.shop-location>
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="map-card" id="sg-l-map-card" lang="{{ $german }}">
    <x-store.map-card :name="$long['word']" :address="$long['text'].' '.$long['code']" latitude="52.5200" longitude="13.4050" :hours="$sgContentHours" phone="+49000000000000" :level="3" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="download-block" id="sg-l-download-block" lang="{{ $german }}">
    <x-store.download-block :block="$sgContentBlock2" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="video-block" id="sg-l-video-block" lang="{{ $german }}">
    <x-store.video-block :block="$sgContentBlock3" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="document-preview" id="sg-l-document-preview" lang="{{ $german }}">
    <x-store.document-preview id="sg-l-doc" :name="$long['word'].' '.$long['code']" url="/styleguide-samples/sample.pdf" :size="123456789" :pages="1234567" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="blockquote" id="sg-l-blockquote" lang="{{ $german }}">
    <x-store.blockquote variant="boxed" :author="$long['name']" :source="$long['title']" url="#main">{{ $long['text'] }} {{ $long['code'] }}</x-store.blockquote>
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="footnote" id="sg-l-footnote" lang="{{ $german }}">
    <p class="type-body">{{ $long['word'] }}<x-store.footnote :number="1234567" group="sg-long" /></p>
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="footnote-list" id="sg-l-footnote-list" lang="{{ $german }}">
    <x-store.footnote-list :notes="$sgContentNotes" group="sg-long-list" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="divider" id="sg-l-divider" lang="{{ $german }}">
    <x-store.divider :label="$long['title']" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="carousel" id="sg-l-carousel" lang="{{ $german }}">
    <x-store.carousel :label="$long['title']" :slides="$sgContentSlides" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="lightbox" id="sg-l-lightbox" lang="{{ $german }}">
    <x-store.lightbox :label="$long['title']" :images="$sgContentImages" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="audio-player" id="sg-l-audio-player" lang="{{ $german }}">
    <x-store.audio-player src="/styleguide-samples/silence.wav" :title="$long['title'].' '.$long['code']" :transcript="$long['text']" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="list-row" id="sg-l-list-row" lang="{{ $german }}">
    <ul><x-store.list-row :title="$long['title']" :description="$long['code']" :meta="$amount" href="#main" icon="shopping-bag" /></ul>
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="data-table" id="sg-l-data-table" lang="{{ $german }}">
    <x-store.data-table :caption="$long['title']" :columns="$sgContentColumns" :rows="$sgContentRows" :numeric="['price']" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="structured-list" id="sg-l-structured-list" lang="{{ $german }}">
    <x-store.structured-list :caption="$long['title']" :rows="$sgContentRows2" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="tree-view" id="sg-l-tree-view" lang="{{ $german }}">
    <x-store.tree-view :label="$long['title']" :items="$sgContentItems4" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="tabs" id="sg-l-tabs" lang="{{ $german }}">
    <x-store.tabs :tabs="$sgContentTabs" :aria-label="$long['label']">
        <x-store.tab-panel id="sg-l-tab-a"><p class="type-body">{{ $long['code'] }}</p></x-store.tab-panel>
        <x-store.tab-panel id="sg-l-tab-b"><p class="type-body">{{ $long['text'] }}</p></x-store.tab-panel>
    </x-store.tabs>
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="tab-panel" id="sg-l-tab-panel" lang="{{ $german }}">
    <x-store.tabs :folded="true" :tabs="$sgContentTabs2"><x-store.tab-panel id="sg-l-fold" :title="$long['title'].' '.$long['code']"><p class="type-body">{{ $long['text'] }}</p></x-store.tab-panel></x-store.tabs>
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="tag" id="sg-l-tag" lang="{{ $german }}">
    <x-store.tag :label="$long['title']" />
    <x-store.tag :label="$long['code']" :selectable="true" />
    <x-store.tag :label="$long['word']" :dismissible="true" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="tag-group" id="sg-l-tag-group" lang="{{ $german }}">
    <x-store.tag-group :label="$long['title']"><x-store.tag :label="$long['word']" /><x-store.tag :label="$long['code']" /></x-store.tag-group>
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="avatar" id="sg-l-avatar" lang="{{ $german }}">
    <x-store.avatar :name="$long['name']" size="xl" status="online" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="avatar-group" id="sg-l-avatar-group" lang="{{ $german }}">
    <x-store.avatar-group :people="$sgContentPeople" :label="$long['title']" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="counter-badge" id="sg-l-counter-badge" lang="{{ $german }}">
    <x-store.counter-badge :count="1234567" :max="9999999" :label="$long['title']" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="post-list" id="sg-l-post-list" lang="{{ $german }}">
    <x-store.post-list :items="$sgContentItems5" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="blog-tools" id="sg-l-blog-tools" lang="{{ $german }}">
    <x-store.blog-tools action="#main" name="sg-l-q" :search="$long['code']" :filtered="true" :topics="$sgContentTopics" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="sitemap-list" id="sg-l-sitemap-list" lang="{{ $german }}">
    <x-store.sitemap-list :sections="$sgContentSections" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="language-links" id="sg-l-language-links" lang="{{ $german }}">
    <x-store.language-links :links="$sgContentLinks" />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="privacy-notice" id="sg-l-privacy-notice">
    <x-store.privacy-notice />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="cookie-register" id="sg-l-cookie-register">
    <x-store.cookie-register />
</div>
<div class="sg-long" data-specimen="long" data-specimen-of="edited-notice" id="sg-l-edited-notice">
    <x-store.edited-notice />
</div>
