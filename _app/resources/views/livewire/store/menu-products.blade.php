<div data-menu-products>
    @foreach ($panels as $panel)
        <section x-show="active === @js($panel['id'])" x-cloak aria-label="{{ $panel['label'] }}" wire:key="menu-products-{{ $panel['id'] }}" data-menu-products-list="{{ $panel['id'] }}">
            @if ($panel['cards'] === [])
                <p class="type-body p-card-compact" data-preview-empty>{{ __('store.category_empty') }}</p>
            @else
                <ul role="list" class="header-flyout-list">
                    @foreach ($panel['cards'] as $card)
                        <li wire:key="menu-product-{{ $panel['id'] }}-{{ $card['publicId'] ?? $loop->index }}">
                            <x-store.link :href="$card['url']" class="header-flyout-product" data-preview-item>
                                <x-store.line-picture :picture="$card['image']" :compact="true" />
                                <span data-preview-text class="flex min-w-0 flex-1 flex-col gap-title-desc-tight">
                                    <span class="type-item-title wrap-anywhere">{{ $card['name'] }}</span>
                                    @if ($card['price'] !== null)
                                        <x-store.price :amount="$card['price']" :starting-from="true" />
                                    @endif
                                </span>
                            </x-store.link>
                        </li>
                    @endforeach
                </ul>
            @endif
            <div class="header-flyout-actions">
                <x-store.button :href="$panel['url']" variant="secondary" class="w-full">{{ __('store.see_all', ['name' => $panel['label']]) }}<x-store.icon name="arrow-right" size="sm" /></x-store.button>
            </div>
        </section>
    @endforeach
    <p class="header-flyout-loading" role="status" wire:loading><x-store.spinner />{{ __('store_header.loading') }}</p>
</div>
