<?php

declare(strict_types=1);

namespace App\Data\Promotions;

use App\Models\FxRate;

/**
 * What promotions are measured against for one cart: its lines (and the lines without a dealer price), currency and exchange rate,
 * the buyer and the chosen carrier. Everything comes from the server.
 */
final readonly class PromotionRequest
{
    public function __construct(
        public CartBasis $basis,
        public string $currencyCode,
        public string $customerKey,
        public ?CartBasis $retailBasis = null,
        public ?EligibilityContext $context = null,
        public ?FxRate $rate = null,
        public ?string $carrierCode = null,
    ) {}

    /**
     * The one-way keys of the e-mail and phone given so far.
     *
     * @return list<string>
     */
    public function buyerKeys(): array
    {
        return $this->context->buyerKeys ?? [];
    }
}
