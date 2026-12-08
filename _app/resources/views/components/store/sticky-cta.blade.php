@props(['price', 'label', 'href' => '#product-wizard', 'watch' => ['[data-add-to-cart]', '[data-wizard]']])

{{-- Phone only. Shows the price and a button that jumps to the buying form while its form is out of view (PWA-26). The button keeps its own width and drops under a long price instead of being squeezed; only a label wider than the whole bar wraps. --}}
<x-store.bottom-bar :label="$label" x-data="stickyCta({{ \Illuminate\Support\Js::from($watch) }})" x-show="! hidden" x-cloak data-sticky-cta {{ $attributes }}>
    <div class="sticky-cta-row">
        <div class="sticky-cta-price">{{ $price }}</div>
        <x-store.button variant="primary" size="lg" :href="$href" class="sticky-cta-action">{{ $label }}</x-store.button>
    </div>
</x-store.bottom-bar>
