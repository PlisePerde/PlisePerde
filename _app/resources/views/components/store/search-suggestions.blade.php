@props(['id', 'query', 'suggestions' => [], 'recent' => [], 'products' => [], 'allUrl' => null, 'state' => 'ready', 'input' => null])

@php
    $highlighter = app(\App\Services\Search\SearchHighlighter::class);
    $locale = app()->getLocale();
    $mark = static fn (string $text): \Illuminate\Support\HtmlString => $highlighter->markup($highlighter->parts($text, $query, $locale));
    $groups = array_filter([
        'queries' => ['label' => __('layout.suggestions.queries'), 'items' => $suggestions],
        'recent' => ['label' => __('layout.suggestions.recent'), 'items' => $recent],
    ], static fn (array $group): bool => $group['items'] !== []);
    $hasResults = $groups !== [] || $products !== [];
    $state = $state === 'loading' ? 'loading' : ($hasResults ? 'ready' : 'empty');
    $position = 0;
@endphp

{{-- The suggestion list under the search field (design-system.md §8): query suggestions, recent searches, product hits and a "see all results" row in one listbox. It only draws; the field keeps focus and the Alpine hook moves aria-activedescendant with the arrows, so the existing search box stays as it is. The typed part of each text is marked with <mark>, built from escaped pieces by the shared SearchHighlighter. --}}
<div id="{{ $id }}" x-data="storeSearchSuggestions(@js($input), @js($id.'-list'))" {{ $attributes->class('border border-border bg-surface text-sm') }} data-search-suggestions="{{ $state }}">
    @if ($state === 'loading')
        <x-store.inline-loading class="p-4" :text="__('layout.suggestions.loading')" />
    @elseif ($state === 'empty')
        <p role="status" class="p-4 text-text-muted wrap-anywhere" data-suggestions-empty>{{ __('layout.suggestions.empty', ['query' => $query]) }}</p>
    @else
        <div id="{{ $id }}-list" role="listbox" aria-label="{{ __('layout.suggestions.label') }}" class="flex flex-col">
            @foreach ($groups as $key => $group)
                <div role="group" aria-labelledby="{{ $id }}-{{ $key }}" class="border-b border-border">
                    <p id="{{ $id }}-{{ $key }}" role="presentation" class="type-eyebrow px-card pt-3 pb-1">{{ $group['label'] }}</p>
                    @foreach ($group['items'] as $item)
                        <x-store.link :href="$item['url']" :mark="false" role="option" id="{{ $id }}-option-{{ ++$position }}" aria-selected="false" tabindex="-1" class="suggestion-option tap flex items-center gap-3 px-4 wrap-anywhere">
                            <x-store.icon :name="$key === 'recent' ? 'clock' : 'magnifying-glass'" size="size-4 text-text-subtle" />
                            <span class="min-w-0 flex-1 wrap-anywhere">{{ $mark($item['label']) }}</span>
                        </x-store.link>
                    @endforeach
                </div>
            @endforeach
            @if ($products !== [])
                <div role="group" aria-labelledby="{{ $id }}-products" class="border-b border-border">
                    <p id="{{ $id }}-products" role="presentation" class="type-eyebrow px-card pt-3 pb-1">{{ __('layout.suggestions.products') }}</p>
                    @foreach ($products as $product)
                        <x-store.link :href="$product['url']" :mark="false" role="option" id="{{ $id }}-option-{{ ++$position }}" aria-selected="false" tabindex="-1" class="suggestion-option tap flex flex-wrap items-center gap-x-3 px-4 py-2 wrap-anywhere">
                            <span class="flex size-12 shrink-0 items-center justify-center overflow-hidden bg-surface-sunken">
                                @if (($product['image'] ?? null) !== null)
                                    <x-store.responsive-image :image="$product['image']" alt="" sizes="48px" loading="lazy" class="size-12 object-cover" />
                                @else
                                    <x-store.icon name="photo" size="size-5 text-text-subtle" />
                                @endif
                            </span>
                            <span class="min-w-0 flex-1 basis-32 wrap-anywhere">{{ $mark($product['title']) }}</span>
                            @if (($product['price'] ?? null) !== null)
                                <span class="type-price ms-auto max-w-full">{{ $product['price'] }}</span>
                            @endif
                        </x-store.link>
                    @endforeach
                </div>
            @endif
            @if ($allUrl !== null)
                <x-store.link :href="$allUrl" :mark="false" role="option" id="{{ $id }}-option-{{ ++$position }}" aria-selected="false" tabindex="-1" class="suggestion-option tap flex items-center justify-between gap-3 px-4 font-medium text-link wrap-anywhere" data-suggestions-all>
                    <span class="min-w-0">{{ __('layout.suggestions.see_all', ['query' => $query]) }}</span>
                    <x-store.icon name="arrow-right" size="size-4" />
                </x-store.link>
            @endif
        </div>
    @endif
</div>
