@props(['items'])

<ul class="card-grid grid grid-cols-1 md:grid-cols-2" data-post-list>
    @foreach ($items as $item)
        <li class="flex min-w-0">
            <x-store.article-card class="w-full" :framed="false" :level="2" date-style="short" sizes="(min-width: 48rem) 50vw, 100vw" :title="$item['title']" :href="$item['url']" :excerpt="($item['excerpt'] ?? null) ?: null" :category="$item['category'] ?? null" :date="$item['date']" :minutes="$item['minutes']" :image="$item['image'] ?? null" :alt="($item['image'] ?? null)?->alt ?? ''" />
        </li>
    @endforeach
</ul>
