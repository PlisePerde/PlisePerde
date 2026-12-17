{{-- The prices page's price map and price list (spec 087 design.md "Fiyat Haritası", ADR-0826): first the answer and the map, then the full
     list as a table. The table is whole in the server's HTML, so a crawler and a visitor without a script read every price. --}}
<section class="container-page section-space-bottom" aria-labelledby="price-map-title" data-price-atlas>
    <div class="flex min-w-0 flex-col gap-group">
        <x-store.measured-heading id="price-map-title" :title="__('store.price_map.title')" :intro="$atlas['intro']" />
        <livewire:store.price-map />
    </div>
</section>
@if ($atlas['rows'] !== [])
    <section class="container-page section-space-bottom" aria-labelledby="price-list-title" data-price-list>
        <div class="flex min-w-0 flex-col gap-group">
            <div class="price-map-caption">
                <h2 id="price-list-title" class="type-section-title">{{ __('store.price_map.list_title') }}</h2>
                @if ($atlas['updated'] !== null)
                    <p class="type-caption text-text-muted">{{ __('store.price_map.list_updated', ['date' => '']) }}<time datetime="{{ $atlas['updated']['iso'] }}">{{ $atlas['updated']['date'] }}</time></p>
                @endif
            </div>
            <x-store.data-table :caption="$atlas['caption']" :hide-caption="true" :columns="$atlas['columns']" :rows="$atlas['rows']" :numeric="$atlas['numeric']" :sticky="true" />
            <p class="type-caption text-text-muted">@if ($atlas['taxLabel'] !== null)<strong class="text-text-strong">{{ $atlas['taxLabel'] }}</strong> · @endif{{ __('store.price_map.note') }}</p>
        </div>
    </section>
@endif
