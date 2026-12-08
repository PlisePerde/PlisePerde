<section class="section-space-top min-w-0">
    <x-store.section-heading :title="$block['title'] ?? __('home_content.blocks.blog_title')" :number="$number" :eyebrow="__('home_content.blocks.blog_eyebrow')" />
    <ul class="card-grid grid grid-cols-1 md:grid-cols-3">
        @foreach ($block['posts'] as $post)
            <li class="flex min-w-0">
                <x-store.article-card class="w-full" :framed="false" date-style="short" :title="$post['title']" :href="$post['url']" :date="$post['date'] ?: null" :excerpt="$post['excerpt'] ?: null" />
            </li>
        @endforeach
    </ul>
</section>
