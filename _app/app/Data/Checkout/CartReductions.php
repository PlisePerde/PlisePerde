<?php

declare(strict_types=1);

namespace App\Data\Checkout;

/**
 * The reductions a cart gets right now, in the shown amounts of its zone (with VAT when the zone shows prices that way).
 * `signature` changes whenever what is taken off changes, so a change between showing and ordering can be noticed (KMP-25).
 */
final readonly class CartReductions
{
    /**
     * @param  list<array{title: string, amount_minor: int, free_shipping: bool}>  $rows
     * @param  int  $discountShownMinor  what the item rows take off, as the zone shows amounts
     * @param  int  $discountGrossMinor  the same with VAT, which the amount to pay drops by
     * @param  list<string>  $codeKeys  the coupon codes among the applied promotions: a typed code that is not here took nothing off
     */
    public function __construct(public array $rows, public int $discountShownMinor, public int $discountGrossMinor, public int $vatReductionMinor, public bool $freeShipping, public string $signature, public array $codeKeys = []) {}

    public function usesCode(string $normalizedCode): bool
    {
        return in_array($normalizedCode, $this->codeKeys, true);
    }

    public static function none(): self
    {
        return new self([], 0, 0, 0, false, '');
    }
}
