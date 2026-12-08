<div class="flex min-w-0 flex-col gap-stack" x-data="storeComparePage({{ config('store.compare_limit') }})" x-on:compare-resolved.window="resolved($event.detail)" x-on:compare-remove="remove($event.detail.id)" data-compare-page>
    @if ($unavailable > 0)
        <x-store.alert variant="warning" data-compare-unavailable>{{ trans_choice('product_compare.unavailable', $unavailable, ['count' => $unavailable]) }}</x-store.alert>
    @endif

    @if (! $loaded)
        <p class="type-caption" data-compare-loading>{{ __('product_compare.loading') }}</p>
    @elseif (count($products) >= 2)
        <x-store.compare-table :products="$products" :rows="$rows" :removable="true" />
    @else
        <x-store.empty-state :title="__($products === [] ? 'product_compare.empty' : 'product_compare.one_more')">
            @foreach ($products as $product)
                <p class="flex min-w-0 flex-wrap items-center justify-center gap-action" wire:key="single-{{ $product['id'] }}">
                    <x-store.link :href="$product['url']" class="tap type-body inline-flex min-h-11 items-center break-words underline">{{ $product['name'] }}</x-store.link>
                    <x-store.button variant="link" class="px-2" data-compare-remove="{{ $product['id'] }}" x-on:click="remove($el.dataset.compareRemove)">{{ __('commerce.compare.remove', ['name' => $product['name']]) }}</x-store.button>
                </p>
            @endforeach
            <x-store.button variant="primary" :href="app(\App\Services\Routing\ContentUrl::class)->home()">{{ __('storefront_states.browse_products') }}</x-store.button>
        </x-store.empty-state>
    @endif
</div>
