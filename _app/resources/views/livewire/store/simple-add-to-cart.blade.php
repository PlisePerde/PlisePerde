<div class="flex min-w-0 flex-col gap-stack" id="simple-add" data-simple-add>
    @if ($this->product->type === \App\Enums\ProductType::Standard && $this->variants->count() > 1)
        <x-store.field name="variantId" :label="__('wizard.variant')" class="sm:max-w-xs">
            <x-store.select name="variantId" wire:model.live="variantId" :selected="(string) $variantId">
                @foreach ($this->variants as $variant)
                    <option value="{{ $variant->id }}" @selected($variant->id === $variantId)>{{ $variant->fabricOption?->translatedOrDefault('name', app()->getLocale()) ?? $variant->sku_key }}</option>
                @endforeach
            </x-store.select>
        </x-store.field>
    @endif
    @if ($this->asksQuantity())
        <x-store.quantity :quantity="$quantity" />
    @endif
    @if ($this->soldOut)
        <x-store.stock-line :in-stock="false" data-sold-out />
        <p id="simple-add-reason" class="type-body">{{ __('ds2_checkout.sold_out_reason') }}</p>
        <x-store.button variant="primary" size="lg" class="w-full sm:w-auto sm:self-start" aria-disabled="true" aria-describedby="simple-add-reason">{{ __('store.cart.add') }}</x-store.button>
        @if ($this->offersStockNotice())
            <x-store.stock-alert-form id="simple-stock-alert" action="notifyWhenBack" model="notifyEmail" :sent="$notifySent" class="max-w-md" />
        @endif
    @else
        <x-store.button variant="primary" size="lg" class="w-full sm:w-auto sm:self-start" wire:click="addToCart">{{ __('store.cart.add') }}</x-store.button>
    @endif
</div>
