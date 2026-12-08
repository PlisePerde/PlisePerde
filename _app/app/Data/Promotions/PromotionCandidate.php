<?php

declare(strict_types=1);

namespace App\Data\Promotions;

use App\Enums\PromotionLevel;
use App\Enums\PromotionPriceBasis;
use stdClass;

/**
 * One promotion this cart qualifies for, before the combination rules decide whether it applies: its rule (already in the cart's
 * currency), the cart lines it reaches and how it combines.
 */
final readonly class PromotionCandidate
{
    /**
     * @param  stdClass  $rule  the promotion row, with the amounts in the cart's currency
     * @param  CartBasis  $reached  the lines the promotion's scope leaves, priced before any discount
     */
    public function __construct(
        public stdClass $rule,
        public PromotionLevel $level,
        public CartBasis $reached,
        public bool $combinable,
        public bool $freeShipping,
        public bool $retailLinesOnly,
        public bool $targeted,
        public bool $includesDiscounted,
        public PromotionPriceBasis $priceBasis,
        public ?int $codeId = null,
        public ?string $codeKey = null,
    ) {}

    public function id(): int
    {
        return (int) $this->rule->id;
    }

    public function offerId(): ?int
    {
        return isset($this->rule->offer_id) ? (int) $this->rule->offer_id : null;
    }

    public function endsAt(): ?string
    {
        return isset($this->rule->ends_at) ? (string) $this->rule->ends_at : null;
    }
}
