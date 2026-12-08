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
 * Whether any stored quote of a cart is no longer the price the engine gives today (SPT-08). Reading only; the cart prices itself
 * again through CartService when it is. A fixed quote line keeps its offered price and an invalid line is marked elsewhere.
 */
final readonly class CartPriceCheck
{
    public function __construct(private ConfigurationValidator $validator, private PricingService $pricing, private CustomerGroupContext $groups) {}

    public function isStale(Cart $cart): bool
    {
        $groupId = $this->groups->groupIdForCart($cart->id);

        foreach (CartItem::query()->where('cart_id', $cart->id)->orderBy('id')->get() as $item) {
            try {
                $configuration = $this->validator->validate(new PriceRequest($item->product_id, $item->variant_id, $item->width_mm, $item->height_mm, array_values(array_map(intval(...), $item->configuration['options'] ?? [])), $item->quantity));
            } catch (InvalidConfigurationException) {
                continue;
            }

            if ($this->pricing->price($configuration, $groupId)->unitNetMinor !== $item->quoted_unit_price_minor) {
                return true;
            }
        }

        return false;
    }
}
