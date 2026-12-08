@if (($product['image'] ?? null) !== null)
    <x-store.responsive-image :image="$product['image']" alt="" sizes="144px" loading="lazy" class="mb-2 aspect-square w-36 max-w-full object-cover" />
@endif
<x-store.link :href="$product['url']" standalone class="max-w-full break-words underline">{{ $product['name'] }}</x-store.link>
@if ($removable)
    @php($removeLabel = trans('commerce.compare.remove', ['name' => $product['name']]))
    <x-store.button variant="link" class="tap type-body" data-compare-remove="{{ $product['id'] }}" :aria-label="$removeLabel" x-on:click="$dispatch('compare-remove', { id: $el.dataset.compareRemove })">{{ __('product_compare.remove') }}</x-store.button>
@endif
