<?php

declare(strict_types=1);

namespace App\Exceptions\Promotions;

use RuntimeException;

/**
 * A coupon that cannot be used. The reason is for the server; the customer reads {@see messageKey()}: every reason that would say
 * something about the code itself (unknown, off, outside its dates, used up, used by the buyer, not for this region) gets the one
 * sentence of KMP-38, so a guess learns nothing. Only a cart condition the buyer can change has its own sentence.
 */
final class CouponException extends RuntimeException
{
    /** Reasons a coupon the customer already saw applied can be lost before the order is placed; it is then dropped (KMP). */
    public const array LOST_AT_CONFIRMATION = ['used_up', 'per_customer', 'expired', 'not_active'];

    private const array CART_CONDITIONS = ['minimum', 'dealer_prices', 'carrier'];

    /** True when the last use was taken while this order was being placed: the total the buyer saw is no longer offered. */
    public bool $lostAtRedemption = false;

    private function __construct(public readonly string $reason, public readonly ?int $minimumSubtotalMinor = null)
    {
        parent::__construct('Coupon refused: '.$reason);
    }

    public function messageKey(): string
    {
        return 'store.coupon.'.(in_array($this->reason, self::CART_CONDITIONS, true) ? $this->reason : 'invalid');
    }

    public static function unknown(): self
    {
        return new self('unknown');
    }

    public static function notActive(): self
    {
        return new self('not_active');
    }

    public static function expired(): self
    {
        return new self('expired');
    }

    /** @param int|null $subtotalMinor the least basket the code needs, in the base currency; null when the condition is not an amount */
    public static function minimumNotReached(?int $subtotalMinor = null): self
    {
        return new self('minimum', $subtotalMinor);
    }

    public static function usedUp(): self
    {
        return new self('used_up');
    }

    public static function usedUpAtRedemption(): self
    {
        $exception = self::usedUp();
        $exception->lostAtRedemption = true;

        return $exception;
    }

    public static function alreadyUsedByYou(): self
    {
        return new self('per_customer');
    }

    public static function dealerPrices(): self
    {
        return new self('dealer_prices');
    }

    public static function carrier(): self
    {
        return new self('carrier');
    }

    public static function currency(): self
    {
        return new self('currency');
    }
}
