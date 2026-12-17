{{-- The category guide (spec 096 design.md §5): the "Teknik Föy" language of the home article, under the category's own name. --}}
<x-store.folded-article name="category-text" class="container-page section-space-bottom min-w-0" :title="__('store.category_guide', ['name' => $name])" :minutes="$text['minutes']" :anchors="$text['anchors']" :levels="['h3']">
    <x-store.prose class="category-guide">{{ new \Illuminate\Support\HtmlString($text['html']) }}</x-store.prose>
</x-store.folded-article>
