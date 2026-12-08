<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Enums\CartStatus;
use App\Models\Cart;
use App\Models\Order;
use App\Services\Orders\OrderLinks;
use App\Services\Orders\PlacedCartOrder;
use Livewire\Attributes\Locked;

/**
 * Keeps the payment page on the cart it was opened for (SPT-37, SCO-03): a second tab that confirms a cart already ordered is sent to
 * that order, and a cart changed elsewhere (another tab or device) is shown again before anything is placed.
 * The component declares `cart`, `acceptedLegal`, `formError` and `forgetCart()`.
 */
trait GuardsCheckoutCart
{
    #[Locked]
    public ?int $openedCartId = null;

    #[Locked]
    public ?int $seenCartVersion = null;

    private function openCart(): void
    {
        $this->openedCartId = $this->cart?->id;
        $this->seenCartVersion = $this->cart?->version;
    }

    /**
     * The order the opened cart became, when this visitor owns it; null while it is still open.
     */
    private function orderOfOpenedCart(): ?Order
    {
        return $this->openedCartId === null ? null : app(PlacedCartOrder::class)->forCart($this->openedCartId);
    }

    private function redirectToOrder(Order $order): void
    {
        $this->redirect(app(OrderLinks::class)->signed($order), navigate: true);
    }

    /**
     * True when the cart is not the one the page showed last; the page then shows the current cart and asks for a new confirmation.
     */
    private function cartMovedElsewhere(Cart $cart): bool
    {
        if ($this->seenCartVersion === null || ($cart->id === $this->openedCartId && $cart->version === $this->seenCartVersion)) {
            return false;
        }

        $this->openCart();
        $this->acceptedLegal = [];
        $this->formError = (string) __('checkout_flow.cart_changed');

        return true;
    }

    /**
     * Called after every render: what the visitor sees now is what the next confirmation is checked against.
     */
    private function rememberSeenCart(): void
    {
        $cart = $this->cart;

        if ($cart instanceof Cart && $cart->status === CartStatus::Active) {
            $this->openedCartId = $cart->id;
            $this->seenCartVersion = $cart->version;
        }
    }
}
