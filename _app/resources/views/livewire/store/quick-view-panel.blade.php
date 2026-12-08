<div x-data="storeQuickViewPanel" x-on:quick-view.window="load($event.detail)" data-quick-view-panel>
    <x-store.modal name="quick-view" :title="__('commerce.quick_view.label')" size="lg">
        <div wire:loading.block wire:target="show">
            <x-store.async-region :label="__('product_compare.loading')" />
        </div>
        <div wire:loading.remove wire:target="show">
            @if ($view !== null)
                <div wire:key="quick-view-{{ $product }}" data-quick-view-product="{{ $product }}">
                    <x-store.quick-view-body :heading="$view['name']" :product-name="$view['name']" :url="$view['url']" :price="$view['price']" :compare-at="$view['compareAt']" :image="$view['image']" :options="$view['options']" :notes="$view['notes']" :summary="$view['summary']" :starting-from="true" />
                </div>
            @elseif ($product !== '')
                <p class="type-body" data-quick-view-unavailable>{{ __('product_compare.quick_view_unavailable') }}</p>
            @endif
        </div>
    </x-store.modal>
</div>
