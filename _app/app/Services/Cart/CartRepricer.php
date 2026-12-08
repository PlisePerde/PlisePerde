<?php

declare(strict_types=1);

namespace App\Services\Cart;

use App\Data\Pricing\PriceRequest;
use App\Exceptions\Pricing\InvalidConfigurationException;
use App\Models\Cart;
use App\Models\CartItem;
use App\Services\Customers\CustomerGroupContext;
use App\Services\Pricing\ConfigurationValidator;
use App\Services\Pricing\PricingService;

/**
 * Prices every line of a cart again with the owner's current group (B2B-22, SPT-14). A line whose unit price moves keeps the amount the
 * customer saw, so the cart can say "price updated". A line whose configuration is no longer valid keeps its old quote: the cart marks it
 * and checkout rejects it. Callers hold the cart root (CartRoot).
 */
final readonly class CartRepricer
{
    public function __construct(
        private ConfigurationValidator $validator,
        private PricingService $pricing,
        private CustomerGroupContext $groups,
        private CartLineQuote $quotes,
    ) {}

    /**
     * @return int how many lines changed their unit price
     */
    public function apply(Cart $cart): int
    {
        $groupId = $this->groups->groupIdForCart($cart->id);
        $changed = 0;

        foreach ($cart->items()->orderBy('id')->get() as $item) {
            $before = $item->quoted_unit_price_minor;
            $enteredBefore = $item->quoted_entered_unit_minor;

            if ($this->priceLine($cart, $item, $groupId) && $before !== null && (int) $item->quoted_unit_price_minor !== (int) $before && $this->customerSeesAChange($enteredBefore, $item->quoted_entered_unit_minor)) {
                $item->previous_unit_price_minor = (int) $before;
                $changed++;
            }

            $item->save();
        }

        return $changed;
    }

    /**
     * A VAT rate that moves changes the net of a price entered with VAT while the customer still pays the same amount, so it is no
     * "price updated" (AYR-13): the typed price is what the customer saw, and only when it moved is the line's price a change.
     */
    private function customerSeesAChange(?int $enteredBefore, ?int $enteredNow): bool
    {
        return $enteredBefore === null || $enteredNow === null || $enteredBefore !== $enteredNow;
    }

    private function priceLine(Cart $cart, CartItem $item, ?int $groupId): bool
    {
        try {
            $configuration = $this->validator->validate(new PriceRequest($item->product_id, $item->variant_id, $item->width_mm, $item->height_mm, array_values(array_map(intval(...), $item->configuration['options'] ?? [])), $item->quantity));
        } catch (InvalidConfigurationException) {
            return false;
        }

        $breakdown = $this->pricing->price($configuration, $groupId);

        $this->quotes->apply($item, $breakdown, $cart, $configuration->product);

        return true;
    }
}
