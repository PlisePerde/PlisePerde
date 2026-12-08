<?php

declare(strict_types=1);

namespace App\Services\Automations;

use App\Models\Cart;
use App\Services\Cart\CartService;

/**
 * A cart reopened from a reminder is priced again with today's rules (OTM-38). The lines whose price moved are
 * remembered for the cart page, which says so; lines that can no longer be bought are flagged by the page itself.
 */
final readonly class RestoredCartCheck
{
    public const string SESSION_KEY = 'restored_cart_repriced';

    public function __construct(private CartService $carts) {}

    public function run(Cart $cart): void
    {
        $before = $cart->items()->pluck('quoted_unit_price_minor', 'id')->all();
        $this->carts->reprice($cart);
        $after = $cart->items()->pluck('quoted_unit_price_minor', 'id')->all();
        $changed = array_keys(array_filter($after, static fn (mixed $price, int $id): bool => array_key_exists($id, $before) && $before[$id] !== $price, ARRAY_FILTER_USE_BOTH));

        session()->put(self::SESSION_KEY, $changed);
    }
}
