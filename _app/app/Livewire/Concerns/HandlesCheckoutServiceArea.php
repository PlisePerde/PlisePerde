<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Enums\ProductType;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Services\Cart\CartService;
use App\Services\Cart\CurrentCart;
use App\Services\Services\ServiceArea;

/**
 * The service lines of the checkout page: the delivery place they were checked for fills the empty address fields, a line is marked
 * while the chosen address cannot get it, and one click takes the unreachable services out. The component declares the address
 * fields and the notices these methods write to.
 */
trait HandlesCheckoutServiceArea
{
    /**
     * The province and district the cart's services were checked for fill the empty delivery fields (HZM-05); placing the
     * order checks the final address again.
     */
    private function prefillServicePlace(): void
    {
        $cart = $this->cart;

        // The province and district lists belong to the home country; a foreign address ignores them.
        if ($this->provinceId === '' && $cart instanceof Cart && $cart->service_province_id !== null && $cart->service_district_id !== null) {
            $this->provinceId = (string) $cart->service_province_id;
            $this->districtId = (string) $cart->service_district_id;
        }
    }

    /**
     * "Checkout changed": the services cannot reach this address, so they are taken out with one click (HZM-06).
     */
    public function removeServiceLines(): void
    {
        $cart = $this->cart;

        if (! $cart instanceof Cart) {
            return;
        }

        $current = app(CurrentCart::class)->forWriting();
        app(CartService::class)->removeServices($cart, $current['user'], $current['token']);
        $this->forgetCart();
        $this->serviceBlocked = false;
        $this->formError = null;
        session()->flash('services-removed', true);
        $this->dispatch('cart-updated');
    }

    protected function lineNotice(CartItem $item): ?string
    {
        if ($this->shortLineHash !== null && $item->configuration_hash === $this->shortLineHash) {
            return (string) __('checkout_flow.line_out_of_stock');
        }

        return $this->serviceUnreachable($item) ? (string) __('checkout_flow.line_service_area') : null;
    }

    /**
     * SPT-22: a service line is marked while the chosen address cannot get it.
     */
    private function serviceUnreachable(CartItem $item): bool
    {
        if (! in_array($item->product_id, $this->serviceProductIds(), true)) {
            return false;
        }

        if (! $this->isDomestic()) {
            return true;
        }

        return $this->provinceId !== '' && $this->districtId !== '' && ! app(ServiceArea::class)->covers((int) $this->provinceId, (int) $this->districtId);
    }

    /**
     * @return list<int>
     */
    private function serviceProductIds(): array
    {
        return array_values($this->lineProducts->filter(static fn (Product $product): bool => $product->type === ProductType::Service)->keys()->map(intval(...))->all());
    }
}
