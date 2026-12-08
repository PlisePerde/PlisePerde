<section class="section-space-top min-w-0" aria-labelledby="home-categories-title">
    <h2 id="home-categories-title" class="sr-only">{{ $block['title'] ?? __('store.home.categories') }}</h2>
    <p class="sr-only">{{ __('store.home.categories_intro') }}</p>
    <ul role="list" aria-labelledby="home-categories-title" class="home-category-grid grid gap-(--spacing-grid-gap) md:grid-cols-3 lg:grid-cols-6">
        @foreach ($block['items'] as $category)
            <li class="min-w-0"><x-store.category-card :name="$category['tile_title'] ?? $category['name']" :url="$category['url']" :image="$category['picture'] ?? null" :description="$category['description'] ?? null" :overlay="true" /></li>
        @endforeach
    </ul>
</section>
