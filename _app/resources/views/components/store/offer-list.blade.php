@props(['offers', 'placement'])

@if ($offers !== [])
    <section {{ $attributes->class('flex min-w-0 flex-col gap-stack') }} aria-labelledby="offers-{{ $placement }}-title" data-offers="{{ $placement }}">
        <h2 id="offers-{{ $placement }}-title" class="type-section-title break-words">{{ __('store.offers.title') }}</h2>
        <ul class="card-grid grid grid-cols-1 sm:grid-cols-2">
            @foreach ($offers as $offer)
                <li class="card-tile flex min-w-0 flex-col gap-title-desc p-card" wire:key="offer-{{ $placement }}-{{ $offer['id'] }}">
                    <p class="type-card-title break-words">{{ $offer['title'] }}</p>
                    @if ($offer['body'])
                        <p class="type-body break-words">{{ $offer['body'] }}</p>
                    @endif
                    @if ($offer['discount'])
                        <p><x-store.badge variant="cart-discount">{{ __('store.offers.discount', ['percent' => $offer['discount']]) }}</x-store.badge></p>
                    @endif
                    <x-store.button variant="secondary" class="mt-auto w-full sm:w-auto sm:self-start" :href="$offer['url']">{{ __('store.offers.view') }}<span class="sr-only">: {{ $offer['title'] }}</span></x-store.button>
                </li>
            @endforeach
        </ul>
    </section>
@endif
