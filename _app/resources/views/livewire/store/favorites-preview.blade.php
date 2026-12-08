@php($favoritesUrl = app(\App\Services\Routing\StorePages::class)->url('favorites'))

<div x-data="favoritesPreview" x-on:header-flyout-shown.window="if ($event.detail === 'favorites') ask()" x-on:favorites-changed.window="changed()" data-favorites-preview>
    @if (! $loaded)
        <p class="header-flyout-loading" role="status"><x-store.spinner />{{ __('store_header.loading') }}</p>
    @else
    <p class="type-card-title border-b border-border p-card-compact">{{ __('store.favorites.title') }}</p>
    @if ($cards === [])
        <p class="type-body p-card-compact" data-preview-empty>{{ __('store.favorites.empty') }}</p>
    @else
        <ul role="list" class="header-flyout-list">
            @foreach ($cards as $card)
                <li wire:key="favorite-preview-{{ $card['publicId'] }}">
                    <x-store.link :href="$card['url']" class="header-flyout-product" data-preview-item>
                        <x-store.line-picture :picture="$card['image']" :compact="true" />
                        <span data-preview-text class="flex min-w-0 flex-1 flex-col gap-title-desc-tight">
                            <span class="type-item-title wrap-anywhere">{{ $card['name'] }}</span>
                            <x-store.price :amount="$card['price']" :starting-from="true" />
                        </span>
                    </x-store.link>
                </li>
            @endforeach
        </ul>
    @endif
    <div class="header-flyout-actions">
        <x-store.button :href="$favoritesUrl" variant="secondary" class="w-full">{{ __('store_header.favorites.show_all') }}</x-store.button>
    </div>
    @endif
</div>
