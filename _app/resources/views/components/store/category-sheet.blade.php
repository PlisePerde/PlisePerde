@props(['name', 'categories'])

{{-- The categories tab opens this sheet over the current page (PWA-05, PWA-24). --}}
<x-store.bottom-sheet :name="$name" :title="__('store.tabs.categories')" :attributes="$attributes">
    <nav aria-label="{{ __('store.tabs.categories') }}">
        <ul role="list" class="card-grid grid grid-cols-2">
            @foreach ($categories as $category)
                <li class="card-tile min-w-0"><x-store.link :href="$category['url']" :aria-current="$category['active'] ? 'page' : null" class="tap type-item-title flex h-full min-w-0 items-center px-card-compact py-card-compact hyphens-auto break-words active:bg-surface-sunken">{{ $category['label'] }}</x-store.link></li>
            @endforeach
        </ul>
    </nav>
</x-store.bottom-sheet>
