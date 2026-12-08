<section class="section-space-top min-w-0">
    <x-store.section-heading :title="$block['title'] ?? __('home_content.instagram.title')" :number="$number" eyebrow="Instagram" :link="$block['all_url'] ?? null" :link-label="__('home_content.instagram.view_all')" />
    <x-store.instagram-grid :items="$block['items']" />
</section>
