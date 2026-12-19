@php($guide = app(\App\Services\Content\StorePageTexts::class)->article($page, app()->getLocale()))
@if ($guide !== null)
    {{-- The guide below the tool of a fixed page (spec 101): the folded article of the home page and the blog, edited on the page's SEO screen. --}}
    <x-store.folded-article name="page-guide" class="container-page section-space-bottom min-w-0" :title="$guide['title']" :minutes="$guide['minutes']" :anchors="$guide['anchors']" :levels="['h3']">
        <x-store.prose class="category-guide">{{ new \Illuminate\Support\HtmlString($guide['html']) }}</x-store.prose>
    </x-store.folded-article>
@endif
