<?php

declare(strict_types=1);

namespace App\Data\Promotions;

/**
 * Who is buying and through which door, as the server knows it (never taken from the client).
 */
final readonly class EligibilityContext
{
    /**
     * @param  list<string>  $channels  every channel the order belongs to (its source, plus `b2b` for a dealer)
     * @param  list<string>  $buyerKeys  one-way keys of the e-mail and phone the order is placed with (KMP-19); empty before checkout
     */
    public function __construct(public int $zoneId, public ?int $userId, public ?int $customerGroupId, public array $channels, public array $buyerKeys = []) {}
}
