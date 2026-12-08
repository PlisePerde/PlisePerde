<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Actions\Cart\AddConfiguredLine;
use App\Data\Pricing\PriceRequest;
use App\Data\Pricing\ValidConfiguration;
use App\Enums\ConfigurationErrorCode;
use App\Exceptions\Inventory\InsufficientStockException;
use App\Exceptions\Pricing\InvalidConfigurationException;
use App\Models\CartItem;
use App\Services\Inventory\StockAvailability;
use App\Services\Pricing\ConfigurationValidator;
use App\Services\Services\ServiceLines;
use App\Settings\InventorySettings;

/**
 * Puts the configured product into the cart from the wizard; the component declares the choices and notices these methods read and write.
 */
trait AddsWizardToCart
{
    public function addToCart(): void
    {
        $request = $this->priceRequest();

        if (! $request instanceof PriceRequest) {
            $this->dispatch('toast', message: __('store.wizard.incomplete'));

            return;
        }

        try {
            $configuration = app(ConfigurationValidator::class)->validate($request);
        } catch (InvalidConfigurationException $exception) {
            $this->dispatch('toast', message: __($exception->errors[0]->code === ConfigurationErrorCode::ProductUnavailable ? 'wizard.product_gone' : 'store.wizard.blocked'), type: 'error');

            return;
        }

        // With backorders on, a short material delays the delivery instead of refusing the order (STK-34).
        if (! app(InventorySettings::class)->allow_backorder && ! app(StockAvailability::class)->isSellable($configuration)) {
            $this->dispatch('toast', message: __('store.wizard.not_enough_stock'), type: 'error');

            return;
        }

        $edited = $this->editedLine();

        if ($this->isEditing() && ! $edited instanceof CartItem) {
            $this->editLine = '';
            $this->dispatch('toast', message: __('wizard.edit_gone'), type: 'error');

            return;
        }

        try {
            $added = app(AddConfiguredLine::class)->handle($configuration, $edited, $edited instanceof CartItem ? $this->droppedServiceProductIds($edited) : []);
        } catch (InsufficientStockException) {
            $this->dispatch('toast', message: __('store.checkout.out_of_stock'), type: 'error');

            return;
        }

        if ($this->serviceKinds !== []) {
            app(ServiceLines::class)->attach($added['cart'], $added['line'], $this->serviceKinds, $this->serviceProvinceId === '' ? null : (int) $this->serviceProvinceId, $this->serviceDistrictId === '' ? null : (int) $this->serviceDistrictId);
        }

        if ($edited instanceof CartItem) {
            $this->editLine = '';
            $this->dispatch('cart-updated');
            $this->dispatch('toast', message: __('wizard.line_updated'));

            return;
        }

        $this->announceCartAddition($this->product, $configuration, $added['line']);
    }

    public function changeQuantity(int $delta): void
    {
        $this->quantity = min($this->maxQuantity, max(1, $this->quantity + $delta));
    }

    private function validConfiguration(): ?ValidConfiguration
    {
        $request = $this->priceRequest();

        if (! $request instanceof PriceRequest) {
            return null;
        }

        try {
            return app(ConfigurationValidator::class)->validate($request);
        } catch (InvalidConfigurationException) {
            return null;
        }
    }
}
