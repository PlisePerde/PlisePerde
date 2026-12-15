@props(['items', 'priorityFirst' => false, 'columns' => 2])

<ul @class(['card-grid grid grid-cols-1', 'md:grid-cols-2' => $columns < 3, 'md:grid-cols-2 lg:grid-cols-3' => $columns >= 3]) data-post-list>
    @foreach ($items as $position => $item)
        <li class="flex min-w-0">
            <x-store.article-card class="w-full" :priority="$priorityFirst && $position === 0" :framed="false" :level="3" date-style="short" sizes="{{ $columns >= 3 ? '(min-width: 64rem) 28vw, (min-width: 48rem) 50vw, 100vw' : '(min-width: 48rem) 50vw, 100vw' }}" :title="$item['title']" :href="$item['url']" :excerpt="($item['excerpt'] ?? null) ?: null" :category="$item['category'] ?? null" :author="$item['author'] ?? null" :date="$item['date']" :updated="$item['updated'] ?? null" :minutes="$item['minutes']" :image="$item['image'] ?? null" :alt="($item['image'] ?? null)?->alt ?? ''" />
        </li>
    @endforeach
</ul>
