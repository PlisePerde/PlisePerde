<section class="section-space-top min-w-0">
    @if (isset($block['title']))
        <x-store.section-heading :title="$block['title']" :number="$number" />
    @endif
    <ul class="card-grid grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4">
        @foreach ($block['items'] as $feature)
            <li class="card-tile min-w-0"><x-store.feature-item :title="$feature['title']" :text="$feature['text']" :icon="$feature['icon']" layout="row" /></li>
        @endforeach
    </ul>
</section>
