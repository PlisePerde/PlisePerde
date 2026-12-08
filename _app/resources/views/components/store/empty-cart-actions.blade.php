@php($categories = app(\App\Services\Store\StoreMenu::class)->categories(1))

{{-- The two ways on from an empty cart (error-empty-states.md §3): the shop's categories and, for a member, the favourites. --}}
<div {{ $attributes->class('flex flex-wrap justify-center gap-3') }} data-empty-cart-actions>
    <x-store.button variant="primary" :href="$categories[0]['url'] ?? app(\App\Services\Routing\ContentUrl::class)->home()">{{ __('storefront_states.browse_categories') }}</x-store.button>
    @auth
        <x-store.button variant="secondary" :href="app(\App\Services\Routing\StorePages::class)->url('favorites')">{{ __('storefront_states.favorites_link') }}</x-store.button>
    @endauth
</div>
