@php
    $placeholder = 'data:image/svg+xml,%3Csvg%20xmlns=%27http://www.w3.org/2000/svg%27%20width=%2748%27%20height=%2748%27%3E%3Crect%20width=%2748%27%20height=%2748%27%20fill=%27%23d1d5db%27/%3E%3C/svg%3E';
    $thumbnail = new \App\Data\Media\ResponsiveImage($placeholder, $placeholder, $placeholder.' 48w', 48, 48);
    $accordionItems = [
        ['id' => 'one', 'title' => 'How do I measure my window?', 'body' => 'Measure the width and the height at three points and use the smallest value.', 'open' => true],
        ['id' => 'two', 'title' => 'How long does production take?', 'body' => 'Every blind is made to measure and ships within a few working days.'],
        ['id' => 'three', 'title' => 'Can I change my order after payment?', 'body' => 'Changes are possible until production starts.', 'disabled' => true],
        ['id' => 'four', 'title' => 'A very long question that has to wrap onto several lines on a narrow screen without pushing the arrow out of the row or breaking the layout of the list', 'body' => 'A very long answer that keeps its line length readable and wraps at word boundaries, even when it contains a very long unbroken value such as 0123456789012345678901234567890123456789.'],
    ];
    $queries = [['label' => 'pleated blind white', 'url' => '#main'], ['label' => 'Pleat fabric samples', 'url' => '#main']];
    $recentSearches = [['label' => 'blackout pleated blind', 'url' => '#main']];
    $hits = [
        ['title' => 'White Pleated Blind', 'url' => '#main', 'image' => $thumbnail, 'price' => '1.335'],
        ['title' => 'Pleated Blind With A Very Long Product Name That Has To Be Cut Before It Reaches The Price', 'url' => '#main', 'image' => null, 'price' => '2.450'],
    ];
    $turkishQueries = [['label' => 'Çiçek Desenli Plise', 'url' => '#main'], ['label' => 'ciçek perde', 'url' => '#main']];
    $sitemapSample = [
        'pages' => [['label' => 'Home', 'url' => '#main'], ['label' => 'Contact', 'url' => '#main']],
        'categories' => [['label' => 'Pleated Blinds', 'url' => '#main'], ['label' => 'Roller Blinds', 'url' => '#main']],
        'products' => [['label' => 'White Pleated Blind', 'url' => '#main']],
        'blog' => [],
        'policies' => [['label' => 'Privacy Policy', 'url' => '#main']],
    ];
    $markupQuery = [['label' => '<b>bold</b> & ampersand', 'url' => '#main']];
    $emptySitemap = ['pages' => [], 'categories' => [], 'products' => [], 'blog' => [], 'policies' => []];
    $tocHeadings = [['id' => 'sg-toc-article', 'label' => 'Choosing a fabric', 'level' => 2], ['id' => 'sg-toc-article', 'label' => 'Light filtering (level 3)', 'level' => 3]];
    $skipLinks = [['target' => 'main', 'label' => 'Skip to content'], ['target' => 'sg-toc-article', 'label' => 'Skip to the article']];
@endphp

<div class="flex flex-col gap-6" data-styleguide-card>
    <h3 class="heading-card">Card and card group</h3>
    <p class="text-sm text-text-muted">The generic card: optional media, eyebrow, title (heading level prop), body, meta lines and footer actions. With an address the title is the one link and covers the whole card; the footer buttons stay separate controls. Variants plain, outlined, interactive, selected; vertical or horizontal. product-card and category-card stay as they are.</p>
    <div class="specimens">
        <x-store.card-group :columns="4" tag="ul">
            <x-store.card tag="li" variant="plain" title="Plain" eyebrow="No border">Body text sits on the page background.</x-store.card>
            <x-store.card tag="li" variant="outlined" title="Outlined" eyebrow="Default">One pixel line, no shadow.</x-store.card>
            <x-store.card tag="li" variant="interactive" title="Interactive" href="#main" eyebrow="Link">The whole card is one link. Tab to see the focus ring around the card.</x-store.card>
            <x-store.card tag="li" :selected="true" title="Selected" eyebrow="Choice">The selection is said in words and by an icon, not by colour alone.</x-store.card>
        </x-store.card-group>
        <x-store.card-group :columns="3">
            <x-store.card title="With media, meta and actions" href="#main" :meta="['4 min read', 'Updated today']">
                <x-slot:media><div class="aspect-4/3 w-full bg-surface-sunken"></div></x-slot:media>
                Equal heights: this card is shorter than its neighbour, the actions stay at the bottom.
                <x-slot:footer><x-store.button size="sm" variant="secondary">Save</x-store.button><x-store.button size="sm">Order</x-store.button></x-slot:footer>
            </x-store.card>
            <x-store.card title="A long title that wraps over several lines and a very long value 0123456789012345678901234567890123456789" level="2">A level 2 heading, long text that wraps at word boundaries and never overflows the card, however narrow the column is on a phone.</x-store.card>
            <x-store.card title="Only a title" />
        </x-store.card-group>
        <x-store.card-group layout="list">
            <x-store.card layout="horizontal" title="Horizontal layout" eyebrow="Guide" href="#main" variant="interactive" :meta="['Pleated blinds']">
                <x-slot:media><div class="aspect-4/3 w-full bg-surface-sunken"></div></x-slot:media>
                Media beside the text from the small breakpoint, stacked on a phone.
            </x-store.card>
            <x-store.card layout="horizontal" title="Loading" aria-busy="true">
                <x-store.skeleton variant="line" />
            </x-store.card>
        </x-store.card-group>
        <x-store.card-group :columns="2" class="max-w-xs">
            <x-store.card title="Mobile width">Two columns on a phone become one in this narrow box.</x-store.card>
        </x-store.card-group>
    </div>
</div>

<div class="flex flex-col gap-6" data-styleguide-accordion>
    <h3 class="heading-card">Accordion</h3>
    <p class="text-sm text-text-muted">A generic WAI-ARIA accordion. One item open at a time, or several with "multiple". Arrows, Home and End walk the buttons; a hash in the address opens its item (try the link below). Without JavaScript every region is open. The heading level is a prop. The FAQ block keeps its own markup because it carries FAQ schema; use this one for every other disclosure list.</p>
    <div class="specimens max-w-xl">
        <x-store.accordion id="sg-acc-single" :items="$accordionItems" label="Single" />
        <x-store.accordion id="sg-acc-multiple" :items="$accordionItems" :multiple="true" :level="4" label="Multiple" />
        <p class="text-sm"><x-store.link href="#sg-acc-single-two">Open the second item of the first accordion from a link</x-store.link></p>
    </div>
</div>

<div class="flex flex-col gap-6" data-styleguide-info-panel>
    <h3 class="heading-card">Info panel</h3>
    <p class="text-sm text-text-muted">A callout beside the content, not a status message: an icon, a title, a body and actions. Neutral or highlight; it can fold away when it holds optional detail.</p>
    <div class="specimens max-w-xl">
        <x-store.info-panel title="Free measuring service">
            Book a visit and we measure every window for you.
            <x-slot:actions><x-store.button size="sm" variant="secondary" href="#main">Book a visit</x-store.button></x-slot:actions>
        </x-store.info-panel>
        <x-store.info-panel title="Made to measure" variant="highlight" icon="sparkles">Custom orders cannot be returned once production has started.</x-store.info-panel>
        <x-store.info-panel title="More about the fabric" :collapsible="true" :open="false">Folded away until the visitor opens it with the keyboard or the pointer.</x-store.info-panel>
        <x-store.info-panel title="A very long title that has to wrap without pushing the icon away from its row 0123456789012345678901234567890123456789" :collapsible="true">An open collapsible panel with a long body that wraps at word boundaries.</x-store.info-panel>
    </div>
</div>

<div class="flex flex-col gap-6" data-styleguide-toc>
    <h3 class="heading-card">Table of contents</h3>
    <p class="text-sm text-text-muted">Built in the browser from the h2 and h3 of a container named by a selector (or passed as a headings list so it is on the page without scripting): ids are added when missing, the heading in view carries aria-current. Sticky beside the article from the large breakpoint, folded under its title on a phone. Hidden without JavaScript, and when the article has fewer headings than the minimum.</p>
    <x-store.columns layout="sidebar-left" class="specimens-article">
        <x-store.toc target="#sg-toc-article" />
        <article id="sg-toc-article" tabindex="-1" class="flex flex-col gap-3 text-sm text-text-body">
            <h2 class="heading-section">Choosing a fabric</h2>
            <p>Light filtering fabrics soften the sun; blackout fabrics keep the room dark.</p>
            <h3 class="heading-card">Light filtering</h3>
            <p>Good for living rooms and offices.</p>
            <h3 class="heading-card">Blackout</h3>
            <p>Good for bedrooms.</p>
            <h2 class="heading-section">Measuring</h2>
            <p>Measure inside the window frame.</p>
            <h2 class="heading-section">Choosing a fabric</h2>
            <p>A repeated heading gets its own address.</p>
        </article>
    </x-store.columns>
    <div class="specimens max-w-xs">
        <x-store.toc target="#sg-toc-article" :headings="$tocHeadings" title="Static list, no script needed" />
    </div>
</div>

@php($sgPaginator = new \Illuminate\Pagination\LengthAwarePaginator(array_fill(0, 12, 1), 96, 12, 3, ['path' => '/']))
<div class="flex flex-col gap-6" data-styleguide-load-more>
    <h3 class="heading-card">Load more</h3>
    <p class="text-sm text-text-muted">A button, a polite status line and a bar for the share already shown. With a Livewire action it loads in place; its address is a real link to the next page, so it works without JavaScript. It sits beside the pagination and replaces nothing.</p>
    <div class="specimens">
        <x-store.load-more id="sg-more-link" :shown="24" :total="96" next-url="#main" />
        <x-store.load-more id="sg-more-wire" :shown="48" :total="96" action="loadMore" />
        <x-store.load-more id="sg-more-both" :shown="48" :total="96" next-url="#main" action="loadMore" />
        <x-store.load-more id="sg-more-loading" :shown="48" :total="96" action="loadMore" :loading="true" />
        <x-store.load-more id="sg-more-done" :shown="96" :total="96" />
        <x-store.load-more id="sg-more-empty" :shown="0" :total="0" />
        <x-store.load-more id="sg-more-range" :from="25" :shown="48" :total="96" next-url="#main" action="loadMore" />
        <x-store.load-more id="sg-more-paginator" :paginator="$sgPaginator" />
        <x-store.load-more id="sg-more-big" :shown="1200" :total="123456" next-url="#main" class="max-w-xs" />
    </div>
</div>

<div class="flex flex-col gap-6" data-styleguide-back-to-top>
    <h3 class="heading-card">Back to top</h3>
    <p class="text-sm text-text-muted">A fixed 44 px button that appears after the first screen has scrolled away (an IntersectionObserver on a sentinel, no scroll listener). It scrolls up, moves focus to the main content and skips the animation when the visitor asked for less motion. Scroll down this page to see it; it is hidden without JavaScript.</p>
    <div class="specimens">
        <x-store.back-to-top />
    </div>
</div>

<div class="flex flex-col gap-6" data-styleguide-search-suggestions>
    <h3 class="heading-card">Search suggestions</h3>
    <p class="text-sm text-text-muted">The list under the search field: suggestions, recent searches, product hits with a thumbnail and a "see all results" row, in one listbox. The typed part is marked with escaped markup and matches without regard to case or accents. The Alpine hook moves aria-activedescendant with the arrows; the field keeps focus.</p>
    <div class="specimens max-w-md">
        <x-store.input name="sg-suggest-q" type="search" value="pleat" aria-label="Sample search field" />
        <x-store.search-suggestions id="sg-suggest-full" input="#sg-suggest-q" query="pleat" :suggestions="$queries" :recent="$recentSearches" :products="$hits" all-url="#main" />
        <x-store.search-suggestions id="sg-suggest-accents" query="cicek" :suggestions="$turkishQueries" all-url="#main" />
        <x-store.search-suggestions id="sg-suggest-markup" query="b" :suggestions="$markupQuery" />
        <x-store.search-suggestions id="sg-suggest-loading" query="pleat" state="loading" />
        <x-store.search-suggestions id="sg-suggest-empty" query="zzzz" />
    </div>
</div>

<div class="flex flex-col gap-6" data-styleguide-sitemap>
    <h3 class="heading-card">Site map list</h3>
    <p class="text-sm text-text-muted">The lists of the HTML site map page: pages, categories, products, blog posts and legal documents, one named section each. A section without links is left out; with nothing at all the page says so. The real page lives at its own address in every language.</p>
    <div class="specimens">
        <x-store.sitemap-list :sections="$sitemapSample" />
        <x-store.sitemap-list :sections="$emptySitemap" />
    </div>
</div>

<div class="flex flex-col gap-6" data-styleguide-section>
    <h3 class="heading-card">Section and columns</h3>
    <p class="text-sm text-text-muted">The page-section helpers. A section is a full-width band (default, muted, inverse, bordered) with a container width and an optional heading and anchor id; columns lay out two to four equal columns or a sidebar beside a main column, and collapse to one on a phone.</p>
    <div class="specimens">
        <x-store.section id="sg-section-default" title="Default band" description="White ground, page width.">Content of the band.</x-store.section>
        <x-store.section id="sg-section-muted" variant="muted" width="narrow" title="Muted band, narrow container">Content of the band.</x-store.section>
        <x-store.section variant="inverse" width="wide" title="Inverse band" description="Light text on a dark ground.">Content of the band.</x-store.section>
        <x-store.section variant="bordered" :level="3">
            <x-slot:heading>Bordered band with a heading slot</x-slot:heading>
            Lines above and below, no fill.
        </x-store.section>
        <x-store.section width="full" title="A band with a very long title that has to wrap without leaving the screen 0123456789012345678901234567890123456789">Full width.</x-store.section>
        <x-store.columns :count="2"><p class="border border-border p-3 text-sm">One</p><p class="border border-border p-3 text-sm">Two</p></x-store.columns>
        <x-store.columns :count="3" gap="sm"><p class="border border-border p-3 text-sm">One</p><p class="border border-border p-3 text-sm">Two</p><p class="border border-border p-3 text-sm">Three</p></x-store.columns>
        <x-store.columns :count="4" gap="lg"><p class="border border-border p-3 text-sm">One</p><p class="border border-border p-3 text-sm">Two</p><p class="border border-border p-3 text-sm">Three</p><p class="border border-border p-3 text-sm">Four</p></x-store.columns>
        <x-store.columns layout="sidebar-right"><p class="border border-border p-3 text-sm">Main column</p><p class="border border-border p-3 text-sm">Sidebar</p></x-store.columns>
    </div>
</div>

<div class="flex flex-col gap-6" data-styleguide-skip-links>
    <h3 class="heading-card">Skip links</h3>
    <p class="text-sm text-text-muted">The first stops of the keyboard path. Each link is hidden until it has focus, then appears at the top of the page and moves focus to its target. The layout renders the main content link; pass more links (navigation, search, footer) for pages that need them. Press Tab from the top of the page to see the first one.</p>
    <div class="specimens">
        <x-store.skip-links :links="$skipLinks" />
        <p class="text-sm text-text-muted">Two links are in this page's tab order after the first one: Skip to content and Skip to the article.</p>
    </div>
</div>
