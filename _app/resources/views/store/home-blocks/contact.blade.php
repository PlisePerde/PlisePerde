<section class="section-space-top min-w-0">
    <x-store.section-heading :title="$block['title'] ?? __('home_content.blocks.contact_title')" :number="$number" />
    <x-store.contact-card :card="$block" />
</section>
