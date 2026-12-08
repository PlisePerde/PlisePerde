<?php

declare(strict_types=1);

namespace App\Data\Returns;

/**
 * What an exchange came to (IAD-57): the replacement order, what the customer still owes for it, and what is left of the credit.
 */
final readonly class ExchangeResult
{
    public function __construct(
        public string $orderPublicId,
        public int $payableMinor,
        public int $excessMinor,
        public bool $identicalReplacement,
    ) {}
}
