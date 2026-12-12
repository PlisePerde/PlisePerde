<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Actions\Cart\AddConfiguredLine;
use App\Data\Pricing\PriceRequest;
use App\Data\Pricing\ValidConfiguration;
use App\Enums\ConfigurationErrorCode;
use App\Exceptions\Inventory\InsufficientStockException;
use App\Exceptions\Pricing\InvalidConfigurationException;
use App\Models\Cart;
use App\Models\CartItem;
use App\Services\Cart\CartService;
use App\Services\Inventory\StockAvailability;
use App\Services\Pricing\ConfigurationValidator;
use App\Services\Services\ServiceLines;
use App\Settings\CartSettings;
use App\Settings\InventorySettings;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Renderless;

/**
 * Puts the configured product into the cart from the wizard; the component declares the choices and notices these methods read and write.
 */
trait AddsWizardToCart
{
    /** `cart_items.room_label` length. */
    private const int ROOM_NAME_LENGTH = 120;

    public function addToCart(): void
    {
        $requests = $this->requestsToAdd();

        if ($requests === []) {
            $missing = $this->missingParts();

            // Nothing is missing in the form, yet a size of the list cannot be priced any more (an option left the catalogue, a price rule changed).
            $fallback = $this->lines !== [] && ! $this->currentMeasureHasInput() ? 'wizard.line_invalid' : 'store.wizard.incomplete';

            $this->dispatch('toast', message: $missing === [] ? __($fallback) : __('wizard.missing_toast', ['items' => implode(', ', array_column($missing, 'label'))]));

            if ($missing !== []) {
                $this->dispatch('wizard-missing', target: $missing[0]['target']);
            }

            return;
        }

        $configurations = [];

        foreach ($requests as [$request, $room]) {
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

            $configurations[] = [$configuration, $room];
        }

        $edited = $this->editedLine();

        if ($this->isEditing() && ! $edited instanceof CartItem) {
            $this->editLine = '';
            $this->dispatch('toast', message: __('wizard.edit_gone'), type: 'error');

            return;
        }

        $addedTotal = 0;
        $doneCount = 0;

        foreach ($configurations as [$configuration, $room]) {
            try {
                $added = app(AddConfiguredLine::class)->handle($configuration, $edited, $edited instanceof CartItem ? $this->droppedServiceProductIds($edited) : []);
            } catch (InsufficientStockException) {
                // The sizes already in the cart leave the list, so a second try does not add them twice.
                $this->lines = array_slice($this->lines, min($doneCount, count($this->lines)));
                $this->dispatch('toast', message: __('store.checkout.out_of_stock'), type: 'error');

                return;
            }

            $doneCount++;

            if ($this->serviceKinds !== []) {
                app(ServiceLines::class)->attach($added['cart'], $added['line'], $this->serviceKinds, $this->serviceProvinceId === '' ? null : (int) $this->serviceProvinceId, $this->serviceDistrictId === '' ? null : (int) $this->serviceDistrictId);
            }

            if ($edited instanceof CartItem) {
                $this->nameEditedLine($added['line'], $edited, $room, $added['cart'], $added['token']);
                $this->editLine = '';
                $this->finishForm();
                $this->dispatch('cart-updated');
                $this->dispatch('toast', message: __('wizard.line_updated'));

                return;
            }

            if ($room !== '' && app(CartSettings::class)->room_names_enabled) {
                app(CartService::class)->nameRoom($added['cart'], $added['line'], $this->roomLabelFor($added['line'], $room), Auth::user(), $added['token']);
            }

            $addedTotal += $configuration->quantity;
            $this->announceCartAddition($this->product, $configuration, $added['line']);
        }

        $this->lines = [];
        $this->finishForm();
        $this->addedQuantity = $addedTotal;
    }

    /**
     * What is in the form has gone into the cart: a made-to-measure form starts empty, so a second tap on the button can never add the
     * same size again; the room name belonged to the line now in the cart, so the next visit starts without it.
     */
    private function finishForm(): void
    {
        if ($this->madeToMeasure) {
            $this->resetCurrentMeasure();

            return;
        }

        $this->roomName = '';
    }

    /**
     * The name typed while a cart line was edited goes onto the saved line: an edit that changes the configuration makes a new line, and
     * the new line has no name yet. An emptied field takes the name off. A line the edit merged into keeps its own name next to it.
     */
    private function nameEditedLine(CartItem $saved, CartItem $edited, string $room, Cart $cart, ?string $token): void
    {
        if (! app(CartSettings::class)->room_names_enabled) {
            return;
        }

        $sameLine = $saved->id === $edited->id || $saved->room_label === null;
        $label = $sameLine ? $room : ($room === '' ? (string) $saved->room_label : $this->roomLabelFor($saved, $room));

        app(CartService::class)->nameRoom($cart, $saved, $label, Auth::user(), $token);
    }

    /**
     * Keeps the room name the shopper is typing in the session without a render (no price work, no rate-limit hit), so a refresh or a
     * return later brings back exactly what the field held, an emptied field included.
     */
    #[Renderless]
    public function rememberRoomName(string $name): void
    {
        $this->roomName = mb_substr($name, 0, self::ROOM_NAME_LENGTH);
    }

    /**
     * What goes into the cart: the finished sizes and the one in the form. A size in the form that is started but not finished stops the
     * whole add (nothing is half added); an empty form adds only the finished sizes. A line being edited is just the form.
     *
     * @return list<array{0: PriceRequest, 1: string}> a request and its room name
     */
    private function requestsToAdd(): array
    {
        if ($this->isEditing()) {
            $request = $this->priceRequest();

            return $request instanceof PriceRequest ? [[$request, trim($this->roomName)]] : [];
        }

        $requests = [];

        foreach ($this->lines as $line) {
            $request = $this->requestForLine($line);

            if (! $request instanceof PriceRequest) {
                return [];
            }

            $requests[] = [$request, $line['room']];
        }

        if ($this->lines === [] || $this->currentMeasureHasInput()) {
            $request = $this->priceRequest();

            if (! $request instanceof PriceRequest) {
                return [];
            }

            $requests[] = [$request, trim($this->roomName)];
        }

        return $requests;
    }

    /**
     * The room name the line carries once this one is added. Two windows of the same size and choices share one cart line (its quantity
     * grows), so a name already on the line is kept and the new one is added next to it; no name is lost.
     */
    private function roomLabelFor(CartItem $line, string $new): string
    {
        $current = $line->room_label === null ? [] : array_map('trim', explode(', ', $line->room_label));
        $names = in_array($new, $current, true) ? $current : [...$current, $new];

        return mb_substr(implode(', ', $names), 0, self::ROOM_NAME_LENGTH);
    }

    /**
     * Starts the next line of the same product: the size, the quantity and the room are cleared, every choice (mounting, colour, fabric) is kept.
     */
    public function startAnotherSize(): void
    {
        $this->widthMm = $this->heightMm = null;
        $this->widthInput = $this->heightInput = $this->widthQuery = $this->heightQuery = '';
        $this->quantity = 1;
        $this->roomName = '';
        $this->addedQuantity = null;
        $this->dispatch('wizard-restart');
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
