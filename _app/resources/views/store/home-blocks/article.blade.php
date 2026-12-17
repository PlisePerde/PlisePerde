{{-- "Teknik Föy" (spec 087 design.md): the article at the foot of the home page, its blocks one heading level under the article's own. --}}
<x-store.folded-article name="home-article" class="section-space-top min-w-0" :title="$block['title']" :minutes="$block['minutes']" :anchors="$block['anchors']" :levels="['h3', 'h4']">
    <x-store.content-blocks :blocks="$block['blocks']" :anchored="true" :level="2" :base="3" />
</x-store.folded-article>
