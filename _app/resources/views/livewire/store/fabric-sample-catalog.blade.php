<div class="flex min-w-0 flex-col gap-group">
    @if ($isEmpty)
        <x-store.empty-state :title="__('ds2_pages.empty_title.samples')" :description="__('samples.empty')">
            <x-store.button variant="primary" :href="app(\App\Services\Routing\StorePages::class)->url('contact')">{{ __('storefront_states.contact') }}</x-store.button>
        </x-store.empty-state>
    @else
        @if ($feeText !== null)
            <p class="type-card-title break-words" data-sample-fee>{{ $feeText }}</p>
        @endif
        <x-store.sample-dispatch />
        <div class="flex min-w-0 flex-wrap items-end gap-stack">
            @if ($lights !== [])
                <x-store.field name="sample-light" :label="__('samples.light')">
                    <x-store.select name="sample-light" wire:model.live="light" :options="['' => __('samples.all')] + $lights" />
                </x-store.field>
            @endif
            @if ($families !== [])
                <x-store.field name="sample-family" :label="__('samples.colour')">
                    <x-store.select name="sample-family" wire:model.live="family" :options="['' => __('samples.all')] + $families" />
                </x-store.field>
            @endif
            <x-store.field name="sample-search" :label="__('samples.search')">
                <x-store.input name="sample-search" type="search" wire:model.live.debounce.300ms="search" maxlength="60" />
            </x-store.field>
        </div>
        @if ($fabrics === [])
            <p role="status" class="type-description">{{ __('samples.no_match') }}</p>
        @else
            <ul role="list" class="store-grid grid gap-grid-gap md:grid-cols-4">
                @foreach ($fabrics as $fabric)
                    <li class="card-tile flex min-w-0 flex-col" wire:key="sample-{{ $fabric['key'] }}" data-sample>
                        @if ($fabric['image'] !== null)
                            <img src="{{ $fabric['image']->url }}" srcset="{{ $fabric['image']->srcset }}" sizes="(min-width: 768px) 25vw, 50vw" alt="{{ $fabric['image']->alt }}" @if (filled($fabric['image']->title ?: $fabric['image']->alt)) title="{{ $fabric['image']->title ?: $fabric['image']->alt }}" @endif aria-hidden="true" width="{{ $fabric['image']->width }}" height="{{ $fabric['image']->height }}" loading="lazy" decoding="async" class="aspect-4/3 w-full object-cover">
                        @elseif ($fabric['colour'] !== null)
                            <svg aria-hidden="true" viewBox="0 0 4 3" preserveAspectRatio="none" class="aspect-4/3 w-full"><rect width="4" height="3" fill="{{ $fabric['colour'] }}" /></svg>
                        @endif
                        <div class="flex min-w-0 grow flex-col justify-between gap-action p-card-compact">
                            <h2 class="type-item-title break-words">{{ $fabric['name'] }}</h2>
                            <x-store.button type="button" variant="secondary" wire:click="request('{{ $fabric['key'] }}')" wire:loading.attr="disabled">{{ __('product_extras.sample_request') }}<span class="sr-only">: {{ $fabric['name'] }}</span></x-store.button>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
        <p><x-store.link :href="app(\App\Services\Routing\StorePages::class)->url('cart')" class="tap inline-flex min-h-11 items-center underline">{{ __('samples.to_cart') }}</x-store.link></p>
    @endif
</div>
