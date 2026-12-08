<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Enums\CartStatus;
use App\Models\Cart;
use App\Models\Order;

/**
 * The order a converted cart became. The caller passes a cart id its own visitor opened (kept locked in the page), so no one can ask
 * for another buyer's order this way.
 */
final class PlacedCartOrder
{
    public function forCart(int $cartId): ?Order
    {
        $converted = Cart::query()->whereKey($cartId)->where('status', CartStatus::Converted)->exists();

        return $converted ? Order::query()->where('cart_id', $cartId)->first() : null;
    }
}
