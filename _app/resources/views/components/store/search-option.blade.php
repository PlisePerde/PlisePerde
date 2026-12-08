@props(['id', 'item', 'product' => false])

{{-- One row of the search list: the link itself is the option, an option holds no other control (WAI-ARIA combobox). --}}
<x-store.link :id="$id" role="option" aria-selected="false" tabindex="-1" :href="$item['url']" {{ $attributes->class('tap flex min-h-11 min-w-0 items-center gap-3 px-3 py-1 hover:bg-surface-muted aria-selected:bg-surface-sunken') }}>
    @if ($product)
        <span class="blueprint relative block size-12 shrink-0 border border-border">
            @if (($item['image'] ?? null) !== null)
                <img src="{{ $item['image'] }}" alt="" width="48" height="48" loading="lazy" decoding="async" class="size-full object-cover">
            @endif
        </span>
    @endif
    <span class="flex min-w-0 flex-1 flex-col">
        <span class="type-body break-words [&_mark]:bg-transparent [&_mark]:font-semibold [&_mark]:text-text-strong">{{ isset($item['parts']) ? app(\App\Services\Search\SearchHighlighter::class)->markup($item['parts']) : $item['name'] }}</span>
        @if ($product)
            <span class="type-caption">{{ $item['price'] }} · {{ $item['inStock'] ? __('search_results.in_stock') : __('search_results.out_of_stock') }}</span>
        @endif
    </span>
</x-store.link>
