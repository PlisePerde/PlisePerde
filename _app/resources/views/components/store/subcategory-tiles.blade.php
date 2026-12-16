@props(['categories' => [], 'label' => null, 'bare' => false])

{{-- The categories under this one, as picture tiles (K-01). `bare` drops the page container: the tiles then sit inside another panel (the empty category page). --}}
@if ($categories !== [])
    <nav @class(['container-page pt-stack' => ! $bare, 'w-full' => $bare]) aria-label="{{ $label ?? __('store.subcategories') }}" {{ $attributes }} @if (! $bare) data-subcategories @endif>
        <ul role="list" class="card-grid store-grid grid md:grid-cols-4 lg:grid-cols-6">
            @foreach ($categories as $category)
                <li class="min-w-0">
                    <x-store.link :href="$category['url']" class="tap group flex h-full flex-col">
                        <span class="blueprint block aspect-square overflow-hidden">
                            {{-- The library's alt text of the page's language (or the category's name, ResponsiveImages); hidden from screen readers, which read the name below. --}}
                            @php($picture = $category['picture'] ?? null)
                            @if ($picture instanceof \App\Data\Media\ResponsiveImage)
                                <img src="{{ $picture->thumb }}" srcset="{{ $picture->srcset }}" sizes="(min-width: 1024px) 16vw, (min-width: 768px) 25vw, 50vw" alt="{{ $picture->alt }}" @if (filled($picture->title ?: $picture->alt)) title="{{ $picture->title ?: $picture->alt }}" @endif aria-hidden="true" width="320" height="320" loading="lazy" decoding="async" class="size-full object-cover">
                            @elseif (($category['image'] ?? null) !== null)
                                <img src="{{ $category['image'] }}" alt="{{ $category['name'] }}" title="{{ $category['name'] }}" aria-hidden="true" width="320" height="320" loading="lazy" decoding="async" class="size-full object-cover">
                            @endif
                        </span>
                        <span class="type-card-title min-w-0 break-words py-card-compact group-hover:text-action-primary">{{ $category['name'] }}</span>
                    </x-store.link>
                </li>
            @endforeach
        </ul>
    </nav>
@endif
