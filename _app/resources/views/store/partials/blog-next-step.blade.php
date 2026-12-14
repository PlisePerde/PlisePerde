@if ($next !== null)
    <section class="container-page section-space-bottom" aria-labelledby="blog-next-title" data-blog-next>
        <x-store.info-panel id="blog-next" :title="$next['title'] ?? $next['label']" variant="highlight" icon="map-pin" :level="2">
            <p>{{ $next['text'] }}</p>
            <x-slot:actions>
                <x-store.button size="sm" :href="$next['url']">{{ $next['label'] }}</x-store.button>
            </x-slot:actions>
        </x-store.info-panel>
    </section>
@endif
