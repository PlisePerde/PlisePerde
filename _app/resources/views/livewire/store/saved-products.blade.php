{{-- The favourites are what the visitor waits for, so their arrival is read out. The recently viewed products arrive on their own on
     every page and would talk over what is being read. --}}
<div x-data x-on:saved-{{ $kind }}.window="$wire.show($event.detail)" data-saved-{{ $kind }} @if ($kind === 'favorites') aria-live="polite" @endif>
    @if ($kind === 'favorites')
        @if ($cards !== [])
            <div data-favorites-list>
                <x-store.grid min="sm">
                    @foreach ($cards as $card)
                        <li wire:key="favorite-{{ $card['publicId'] }}"><x-store.product-card :card="$card" :from-price="true" /></li>
                    @endforeach
                </x-store.grid>
            </div>
        @else
            {{-- Kept hidden until the browser has sent what it remembers. --}}
            <x-store.empty-state :title="__('ds2_pages.empty_title.favorites')" :description="__('store.favorites.empty')" :hidden="! $loaded" data-favorites-empty>
                <x-store.button variant="primary" :href="app(\App\Services\Routing\ContentUrl::class)->home()">{{ __('storefront_states.browse_products') }}</x-store.button>
            </x-store.empty-state>
        @endif
    @else
        <section class="flex min-w-0 flex-col gap-group" aria-labelledby="recent-title" data-recent-section @if ($cards === []) hidden @endif>
            <h2 id="recent-title" class="type-section-title">{{ __('recent.title') }}</h2>
            <div data-recent-list>
                <x-store.grid min="sm">
                    @foreach ($cards as $card)
                        @php
                            // Without the product's public id the card offers no favourite button here.
                            $plain = ['publicId' => null] + $card;
                        @endphp
                        <li wire:key="recent-{{ $card['publicId'] }}"><x-store.product-card :card="$plain" :from-price="true" /></li>
                    @endforeach
                </x-store.grid>
            </div>
        </section>
    @endif
</div>
