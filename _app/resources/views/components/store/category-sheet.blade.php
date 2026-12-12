@props(['name', 'categories'])

{{-- The categories tab opens this sheet over the current page (PWA-05, PWA-24). --}}
<x-store.bottom-sheet :name="$name" :title="__('store.tabs.categories')" :attributes="$attributes">
    <nav aria-label="{{ __('store.tabs.categories') }}">
        <ul role="list" class="card-grid grid grid-cols-2">
            @foreach ($categories as $category)
                <li class="card-tile min-w-0">
                    <x-store.link :href="$category['url']" :aria-current="$category['active'] ? 'page' : null" class="tap flex h-full min-w-0 flex-col active:bg-surface-sunken">
                        <span class="blueprint-lg block aspect-square overflow-hidden">
                            @if (($category['picture'] ?? null) !== null)
                                <x-store.responsive-image :image="$category['picture']" alt="" sizes="50vw" loading="lazy" class="size-full object-cover" />
                            @endif
                        </span>
                        <span class="type-item-title min-w-0 break-words hyphens-auto px-card-compact py-card-compact">{{ $category['label'] }}</span>
                    </x-store.link>
                </li>
            @endforeach
        </ul>
    </nav>
</x-store.bottom-sheet>
