<x-store.model-rail
    id="home-categories-title"
    class="section-space-top"
    :title="$block['title'] ?? __('store.home.categories_title', ['brand' => $brand])"
    :intro="$block['intro'] ?? __('store.home.models_intro')"
    :items="$block['items']"
    :all-url="$block['all']['url'] ?? null"
    :all-label="$block['all']['label'] ?? null"
/>
