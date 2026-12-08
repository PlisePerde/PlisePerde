<?php

declare(strict_types=1);

namespace App\Data\Checkout;

use App\Models\Cart;

/**
 * What a sign-in merge did: the member cart and how many lines had their quantity cut at the line limit (SPT-13).
 */
final readonly class CartMergeResult
{
    public function __construct(public Cart $cart, public int $cappedLines = 0) {}
}
