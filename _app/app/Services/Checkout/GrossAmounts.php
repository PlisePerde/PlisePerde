<?php

declare(strict_types=1);

namespace App\Services\Checkout;

/**
 * A reduction shown with tax: the net reduction plus the tax it would have carried, in the same proportion as the tax of what
 * is left. One rule for the payment page and the contract, so both print the same amount (MSF-23).
 */
final class GrossAmounts
{
    public static function reduction(int $netReduction, int $netAfter, int $taxAfter): int
    {
        if ($netReduction === 0) {
            return 0;
        }

        return $netReduction + ($netAfter > 0 ? intdiv($netReduction * $taxAfter + intdiv($netAfter, 2), $netAfter) : 0);
    }
}
