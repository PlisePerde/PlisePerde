<?php

declare(strict_types=1);

namespace App\Data\Pricing;

final readonly class OptionLine
{
    public function __construct(
        public int $optionId,
        public string $kind,
        public int $amountMinor,
    ) {}

    /**
     * @return array{option_id: int, kind: string, amount_minor: int}
     */
    public function toArray(): array
    {
        return ['option_id' => $this->optionId, 'kind' => $this->kind, 'amount_minor' => $this->amountMinor];
    }
}
