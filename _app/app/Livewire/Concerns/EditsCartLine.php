<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Models\Cart;
use App\Models\CartItem;
use App\Services\Cart\CurrentCart;
use App\Settings\ServiceSettings;

/**
 * "Edit" on a cart line opens the wizard with that line's configuration (SHB-30); saving replaces the line. The address names the
 * line by its configuration hash, which only finds a line in the visitor's own cart. The component declares `productId`,
 * `serviceKinds`, `roomName`, `editLine` and `editNotice`.
 */
trait EditsCartLine
{
    /** The configuration hash of the cart line being edited; empty for a new line. */
    public string $editLine = '';

    public ?string $editNotice = null;

    private function prepareEdit(): void
    {
        if ($this->editLine === '') {
            return;
        }

        $line = $this->editedLine();

        if (! $line instanceof CartItem) {
            $this->editLine = '';
            $this->editNotice = (string) __('wizard.edit_gone');

            return;
        }

        // The name the line carries is what the field shows; saving the edit keeps it, changes it or takes it off.
        $this->roomName = (string) $line->room_label;

        $attached = $this->attachedServiceKinds($line);
        $this->serviceKinds = array_values(array_unique([...$this->serviceKinds, ...array_keys($attached)]));
    }

    private function editedLine(): ?CartItem
    {
        if ($this->editLine === '') {
            return null;
        }

        $cart = app(CurrentCart::class)->find();

        return $cart instanceof Cart ? CartItem::findMainLine($cart->id, $this->productId, $this->editLine) : null;
    }

    public function isEditing(): bool
    {
        return $this->editLine !== '';
    }

    /**
     * @return array<string, int> service kind => the product id of a service hanging on the line
     */
    private function attachedServiceKinds(CartItem $line): array
    {
        $settings = app(ServiceSettings::class);
        $kinds = [];

        foreach (['installation' => $settings->installation_product_id, 'measurement' => $settings->measurement_product_id] as $kind => $productId) {
            if ($productId !== null && $line->hasAttachedProduct($productId)) {
                $kinds[$kind] = $productId;
            }
        }

        return $kinds;
    }

    /**
     * @return list<int> the services on the edited line that the buyer unticked
     */
    private function droppedServiceProductIds(CartItem $line): array
    {
        return array_values(array_diff_key($this->attachedServiceKinds($line), array_flip($this->serviceKinds)));
    }
}
