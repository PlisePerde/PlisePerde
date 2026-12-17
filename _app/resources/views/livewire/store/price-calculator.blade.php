<div class="flex min-w-0 flex-col gap-group" data-price-calculator>
    <form wire:submit="calculate" class="flex min-w-0 flex-col gap-stack" novalidate>
        <div class="flex min-w-0 flex-col gap-title-desc">
            <label for="calculator-product" class="type-label">{{ __('store.price_calculator.product') }}</label>
            <x-store.select name="calculator-product" wire:model="productId" :selected="(string) $productId" :error="$errors->has('productId') ? __('store.price_calculator.choose_first') : null">
                <option value="">{{ __('store.price_calculator.choose') }}</option>
                @foreach ($products as $item)
                    <option value="{{ $item->productId }}" @selected($productId === $item->productId)>{{ $item->name }}</option>
                @endforeach
            </x-store.select>
            @error('productId')<p id="calculator-product-error" class="type-caption text-text-danger" role="alert">{{ __('store.price_calculator.choose_first') }}</p>@enderror
        </div>
        <div class="grid min-w-0 grid-cols-1 gap-stack sm:grid-cols-2">
            <div class="flex min-w-0 flex-col gap-title-desc">
                <label for="calculator-width" class="type-label">{{ __('store.price_calculator.width') }}</label>
                <x-store.input name="calculator-width" type="text" inputmode="numeric" autocomplete="off" :value="$widthCm" wire:model="widthCm" :error="$errors->has('widthCm') ? __('store.price_calculator.size_invalid') : null" />
                @error('widthCm')<p id="calculator-width-error" class="type-caption text-text-danger" role="alert">{{ __('store.price_calculator.size_invalid') }}</p>@enderror
            </div>
            <div class="flex min-w-0 flex-col gap-title-desc">
                <label for="calculator-height" class="type-label">{{ __('store.price_calculator.height') }}</label>
                <x-store.input name="calculator-height" type="text" inputmode="numeric" autocomplete="off" :value="$heightCm" wire:model="heightCm" :error="$errors->has('heightCm') ? __('store.price_calculator.size_invalid') : null" />
                @error('heightCm')<p id="calculator-height-error" class="type-caption text-text-danger" role="alert">{{ __('store.price_calculator.size_invalid') }}</p>@enderror
            </div>
        </div>
        <div><x-store.button type="submit" wire:loading.attr="disabled">{{ __('store.price_calculator.calculate') }}</x-store.button></div>
    </form>

    <div aria-live="polite" data-calculator-result>
        @if ($invalid)
            <p class="type-body text-text-danger" role="alert">{{ __('store.price_calculator.invalid') }}</p>
        @elseif ($price !== null)
            <p class="type-description">{{ __('store.price_calculator.billed', ['width' => $billedWidthMm / 10, 'height' => $billedHeightMm / 10]) }}</p>
            <x-store.price :amount="$price" size="lg" />
        @endif
    </div>
</div>
