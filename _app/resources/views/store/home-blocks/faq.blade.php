<section class="section-space-top min-w-0">
    <div class="max-w-(--container-prose)">
        <x-store.section-heading :title="$block['title'] ?? __('home_content.blocks.faq_title')" :number="$number" />
        <x-store.faq :items="$block['items']" :bare="true" />
    </div>
</section>
